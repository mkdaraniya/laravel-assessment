<?php

namespace Milind\Discounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Discount extends Model
{
    protected $table = 'discounts';
    protected $fillable = [
        'code', 'type', 'value', 'active', 'expires_at', 'global_usage_cap', 'global_usage'
    ];

    protected $casts = [
        'active' => 'boolean',
        'value' => 'decimal:4',
        'global_usage' => 'integer'
    ];

    public function userDiscounts()
    {
        return $this->hasMany(UserDiscount::class);
    }

    public function isActive(): bool
    {
        if (! $this->active) return false;
        if ($this->expires_at && Carbon::now()->greaterThan($this->expires_at)) return false;
        if ($this->global_usage_cap !== null && $this->global_usage >= $this->global_usage_cap) return false;
        return true;
    }
}
