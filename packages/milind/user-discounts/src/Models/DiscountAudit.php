<?php

namespace Milind\Discounts\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountAudit extends Model
{
    protected $table = 'discount_audits';

    protected $fillable = ['discount_id', 'user_type', 'user_id', 'action', 'meta'];

    protected $casts = [
        'meta' => 'array'
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function user()
    {
        return $this->morphTo();
    }
}
