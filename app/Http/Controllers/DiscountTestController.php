<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Milind\Discounts\Models\Discount;
use Milind\Discounts\Services\DiscountService;

class DiscountTestController extends Controller
{
    public function index()
    {
        return view('discount');
    }

    public function discountTest(Request $request, DiscountService $discountService)
    {
        $request->validate([
            'code' => 'required|string',
            'base_amount' => 'required|numeric|min:0',
            'usage_cap' => 'nullable|integer|min:1',
        ]);

        $user = User::firstOrCreate(
            ['email' => 'discount-tester@example.com'],
            ['name' => 'Discount Tester', 'password' => bcrypt('password')]
        );

        $code = strtoupper($request->input('code'));
        $discount = Discount::firstWhere('code', $code);

        if (! $discount) {
            $type = str_ends_with($code, 'F') ? 'fixed' : 'percentage';
            $value = ($type === 'fixed') ? 10.00 : 25.0; // $10 fixed or 25% by default

            $discount = Discount::create([
                'code' => $code,
                'type' => $type,
                'value' => $value,
                'active' => true,
                'global_usage_cap' => null
            ]);
        }

        $usageCap = $request->input('usage_cap') ? (int) $request->input('usage_cap') : null;

        $userDiscount = $discountService->assign($discount, $user, $usageCap);

        $baseAmount = (float) $request->input('base_amount', 100);

        $result = $discountService->apply($user, $baseAmount);

        return redirect()->route('discounts.index')->with('discount_test_result', [
            'discount' => $discount->only(['id','code','type','value']),
            'user_discount' => $userDiscount->only(['id','usage_cap','usage','revoked']),
            'base' => $baseAmount,
            'result' => $result,
        ]);
    }
}
