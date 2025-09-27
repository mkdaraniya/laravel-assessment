<?php

namespace Milind\Discounts\Events;

use Illuminate\Queue\SerializesModels;
use Milind\Discounts\Models\UserDiscount;

class DiscountAssigned
{
    use SerializesModels;

    public $userDiscount;

    public function __construct(UserDiscount $userDiscount)
    {
        $this->userDiscount = $userDiscount;
    }
}
