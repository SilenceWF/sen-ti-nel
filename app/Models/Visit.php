<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One passage through a gate: in and out, or (company cars) out and back. */
class Visit extends Model
{
    public const KINDS = ['truck', 'visitor', 'company_car'];

    protected $guarded = ['id'];

    protected $casts = ['arrived_at' => 'datetime', 'left_at' => 'datetime', 'cancelled_at' => 'datetime', 'anonymised_at' => 'datetime'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function arrivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'arrived_by_id');
    }

    public function leftBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'left_by_id');
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->whereNull('cancelled_at');
    }

    /** Came in and has not left. */
    public function scopeOnSite(Builder $q): Builder
    {
        return $q->valid()->whereNotNull('arrived_at')->whereNull('left_at');
    }

    /** Company cars that drove out and are not back. */
    public function scopeAway(Builder $q): Builder
    {
        return $q->valid()->where('kind', 'company_car')->whereNotNull('left_at')->whereNull('arrived_at');
    }
}
