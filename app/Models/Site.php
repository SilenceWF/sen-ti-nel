<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** A place with a gate. */
class Site extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    /** The gate someone works at: their own, else the one they last chose, else the first. */
    public static function workedBy(User $user, Request $request): ?self
    {
        if ($user->site_id) {
            return self::find($user->site_id);
        }

        return self::active()->find($request->session()->get('gate_site')) ?? self::active()->first();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('name');
    }
}
