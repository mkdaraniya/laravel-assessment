<?php

namespace Milind\Discounts\Models;

use Illuminate\Database\Eloquent\Model;

class UserDiscount extends Model
{
    protected $table = 'user_discounts';

    protected $fillable = [
        'discount_id', 'user_type', 'user_id', 'usage_cap', 'usage_count', 'revoked'
    ];

    protected $casts = [
        'usage_count' => 'integer',
        'usage_cap' => 'integer',
        'revoked' => 'boolean'
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function user()
    {
        return $this->morphTo();
    }

    public function isEligible(): bool
    {
        if ($this->revoked) return false;
        if (!$this->discount || !$this->discount->isActive()) return false;

        $cap = $this->usage_cap ?? 100;
        return $this->usage_count < $cap;
    }
}
