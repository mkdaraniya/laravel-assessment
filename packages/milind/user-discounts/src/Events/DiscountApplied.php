<?php

namespace Milind\Discounts\Events;

use Illuminate\Queue\SerializesModels;
use Milind\Discounts\Models\UserDiscount;

class DiscountApplied
{
    use SerializesModels;

    public $userDiscount;
    public $appliedAmount;
    public $meta;

    public function __construct(UserDiscount $userDiscount, float $appliedAmount, array $meta = [])
    {
        $this->userDiscount = $userDiscount;
        $this->appliedAmount = $appliedAmount;
        $this->meta = $meta;
    }
}
