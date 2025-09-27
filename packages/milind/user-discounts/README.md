# User Discounts Laravel Package

**Created by:** Milind Daraniya  
**Purpose:** Manage user-level discounts in Laravel with stacking rules, usage caps, rounding, and automated audits.

## Features

- Assign discounts to a user.
- Revoke discounts from a user.
- Check if a user is eligible for a discount.
- Apply discounts to totals/orders.
- Handles stacking, max percentage cap, and rounding.
- Expired or inactive discounts ignored.
- Per-user usage cap enforced.
- Concurrency safe.
- Events fired: `DiscountAssigned`, `DiscountRevoked`, `DiscountApplied`.

---

## Installation

```bash
composer require milind/user-discounts
php artisan vendor:publish --provider="Milind\Discounts\UserDiscountsServiceProvider" --tag="migrations"
php artisan vendor:publish --provider="Milind\Discounts\UserDiscountsServiceProvider" --tag="config"
php artisan vendor:publish --provider="Milind\Discounts\DiscountsServiceProvider" --tag=config

php artisan migrate
