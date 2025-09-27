<?php

namespace Milind\Discounts\Events;

use Illuminate\Queue\SerializesModels;
use Milind\Discounts\Models\UserDiscount;

class DiscountRevoked
{
    use SerializesModels;

    public $userDiscount;

    public function __construct(UserDiscount $userDiscount)
    {
        $this->userDiscount = $userDiscount;
    }
}
