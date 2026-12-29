<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** An order that is being produced. */
class ProductionOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['ordered_on' => 'date', 'done_at' => 'datetime'];

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('done_at');
    }

    public function days(): int
    {
        return (int) abs($this->ordered_on->diffInDays(today_local()->toDateString()));
    }
}
