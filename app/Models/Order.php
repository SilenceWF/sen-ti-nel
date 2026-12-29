<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One row of the day's loading list, copied from the ERP. */
class Order extends Model
{
    protected $guarded = ['id'];

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->whereNull('cancelled_at')->orderBy('id');
    }
}
