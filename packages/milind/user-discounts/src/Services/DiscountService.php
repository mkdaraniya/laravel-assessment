<?php

namespace Milind\Discounts\Services;

use Milind\Discounts\Models\Discount;
use Milind\Discounts\Models\UserDiscount;
use Milind\Discounts\Models\DiscountAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Milind\Discounts\Events\DiscountAssigned;
use Milind\Discounts\Events\DiscountRevoked;
use Milind\Discounts\Events\DiscountApplied;

class DiscountService
{
    protected $config;
    protected $db;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->db = DB::connection();
    }

    public function assign(Discount $discount, $user, ?int $usageCap = null): UserDiscount
    {
        $ud = UserDiscount::firstOrCreate(
            [
                'discount_id' => $discount->id,
                'user_type' => get_class($user),
                'user_id' => $user->getKey(),
            ],
            [
                'usage_cap' => $usageCap,
                'usage_count' => 0,
                'revoked' => false,
            ]
        );

        DiscountAudit::create([
            'discount_id' => $discount->id,
            'user_type' => get_class($user),
            'user_id' => $user->getKey(),
            'action' => 'assigned',
            'meta' => ['usage_cap' => $ud->usage_cap]
        ]);

        event(new DiscountAssigned($ud));

        return $ud;
    }

    public function revoke(UserDiscount $userDiscount): UserDiscount
    {
        $userDiscount->revoked = true;
        $userDiscount->save();

        DiscountAudit::create([
            'discount_id' => $userDiscount->discount_id,
            'user_type' => $userDiscount->user_type,
            'user_id' => $userDiscount->user_id,
            'action' => 'revoked'
        ]);

        event(new DiscountRevoked($userDiscount));
        return $userDiscount;
    }

    public function eligibleFor(UserDiscount $userDiscount): bool
    {
        return $userDiscount->isEligible();
    }

    public function apply($user, float $baseAmount, ?Collection $userDiscounts = null): array
    {
        if ($userDiscounts === null) {
            $userDiscounts = UserDiscount::with('discount')
                ->where('user_type', get_class($user))
                ->where('user_id', $user->getKey())
                ->get();
        }

        $eligible = $userDiscounts->filter(function (UserDiscount $ud) {
            return $ud->discount && $ud->isEligible();
        });

        $order = $this->config['stacking_order'] ?? ['fixed', 'percentage'];

        $sorted = $eligible->sortBy(function (UserDiscount $ud) use ($order) {
            $pos = array_search($ud->discount->type, $order, true);
            return $pos === false ? count($order) : $pos;
        })->values();

        $currentAmount = $baseAmount;
        $breakdown = [];

        foreach ($sorted as $ud) {
            $d = $ud->discount;
            if (!$d->isActive() || $ud->revoked) {
                continue;
            }

            $appliedAmount = 0.0;

            if ($d->type === 'fixed') {
                $appliedAmount = min((float)$d->value, $currentAmount);
            } elseif ($d->type === 'percentage') {
                $percentage = min((float)$d->value, $this->config['max_percentage_cap'] ?? 100);
                $appliedAmount = $currentAmount * ($percentage / 100.0);
            } else {
                continue;
            }

            $appliedAmount = $this->round($appliedAmount);

            $usageCap = $ud->usage_cap ?? ($this->config['default_usage_cap'] ?? 100);

            $affected = $this->db->table($ud->getTable())
                ->where('id', $ud->id)
                ->where('revoked', false)
                ->where('usage_count', '<', $usageCap)
                ->update(['usage_count' => DB::raw('usage_count + 1')]);

            if ($affected === 0) {
                $breakdown[] = [
                    'discount_id' => $d->id,
                    'applied' => false,
                    'reason' => 'usage_cap_or_revoked'
                ];
                continue;
            }

            if ($d->global_usage_cap !== null) {
                $globalAffected = $this->db->table($d->getTable())
                    ->where('id', $d->id)
                    ->where('global_usage', '<', $d->global_usage_cap)
                    ->update(['global_usage' => DB::raw('global_usage + 1')]);

                if ($globalAffected === 0) {
                    $this->db->table($ud->getTable())->where('id', $ud->id)->update(['usage_count' => DB::raw('usage_count - 1')]);
                    $breakdown[] = [
                        'discount_id' => $d->id,
                        'applied' => false,
                        'reason' => 'global_usage_cap'
                    ];
                    continue;
                }
            }

            DiscountAudit::create([
                'discount_id' => $d->id,
                'user_type' => $ud->user_type,
                'user_id' => $ud->user_id,
                'action' => 'applied',
                'meta' => [
                    'applied_amount' => $appliedAmount,
                    'base_before' => $currentAmount
                ]
            ]);

            event(new DiscountApplied($ud, $appliedAmount, ['base_before' => $currentAmount]));

            $currentAmount = max(0, $currentAmount - $appliedAmount);

            $breakdown[] = [
                'discount_id' => $d->id,
                'applied' => true,
                'applied_amount' => $appliedAmount,
                'type' => $d->type
            ];

        }

        return [
            'final' => $this->round($currentAmount),
            'breakdown' => $breakdown
        ];
    }

    protected function round(float $val): float
    {
        $mode = $this->config['rounding']['mode'] ?? 'round';
        $precision = $this->config['rounding']['precision'] ?? 2;

        if ($mode === 'ceil') {
            $factor = pow(10, $precision);
            return ceil($val * $factor) / $factor;
        } elseif ($mode === 'floor') {
            $factor = pow(10, $precision);
            return floor($val * $factor) / $factor;
        } else {
            return round($val, $precision);
        }
    }
}
