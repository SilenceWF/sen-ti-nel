<?php

namespace App\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable;

    /**
     * guard: records at the gate of their site. office: fills in the loading list (carrier, plate,
     * production) from any department. viewer: reads every site. auditor: reads everything,
     * the audit trail included, and changes nothing. admin: sets up the app and may do all of it.
     */
    public const ROLES = ['guard', 'office', 'viewer', 'auditor', 'admin'];

    public const THEMES = ['system', 'light', 'dark'];

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'deactivated_by_sync_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'anonymised_at' => 'datetime',
        ];
    }

    public static function normaliseName(string $name): string
    {
        return upper(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value) => self::normaliseName((string) $value));
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->withPivot('is_lead')->withTimestamps()->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('is_active')) {
                $user->deactivated_at = $user->is_active ? null : now();
            }
        });
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** May record at a gate. */
    public function worksAtGate(): bool
    {
        return $this->hasRole('guard', 'admin');
    }

    /** May change the loading list. */
    public function editsLoadings(): bool
    {
        return $this->hasRole('guard', 'office', 'admin');
    }

    /** Reads the log of every site. */
    public function seesAllSites(): bool
    {
        return $this->hasRole('office', 'viewer', 'auditor', 'admin');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** Departments I manage. @return int[] */
    public function managedDepartmentIds(): array
    {
        return $this->departments()->wherePivot('is_lead', true)->pluck('departments.id')->all();
    }

    public function inDepartment(string $key): bool
    {
        return $this->departments()->where('departments.key', $key)->exists();
    }

    /** @return int[] */
    public function departmentIds(): array
    {
        return $this->relationLoaded('departments')
            ? $this->departments->pluck('id')->all()
            : $this->departments()->pluck('departments.id')->all();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /** Emails are written in the language the person chose, else the company default. */
    public function preferredLocale(): string
    {
        return $this->locale ?: (string) setting('default_locale', config('app.locale'));
    }
}
