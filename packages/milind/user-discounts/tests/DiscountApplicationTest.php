<?php

namespace Milind\Discounts\Tests;

use Orchestra\Testbench\TestCase;
use Milind\Discounts\DiscountsServiceProvider;
use Milind\Discounts\Models\Discount;
use Milind\Discounts\Models\UserDiscount;
use Milind\Discounts\Services\DiscountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

class DiscountApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app)
    {
        return [DiscountsServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->app['config']->set('database.default', 'sqlite');
        $this->app['config']->set('database.connections.sqlite.database', ':memory:');

        $this->app['db']->connection()->getSchemaBuilder()->create('users', function ($table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    protected function getEnvironmentSetUp($app)
    {
        Config::set('discounts.stacking_order', ['fixed', 'percentage']);
        Config::set('discounts.max_percentage_cap', 50);
        Config::set('discounts.rounding', ['mode' => 'round', 'precision' => 2]);
    }

    /** @test */
    public function usage_cap_prevents_double_application_and_is_atomic_in_behavior()
    {
        $userId = \DB::table('users')->insertGetId(['name' => 'Test']);

        $d = Discount::create([
            'code' => 'HALF',
            'type' => 'percentage',
            'value' => 50,
            'active' => true
        ]);

        $user = new class {
            public $id;
            public function getKey() { return $this->id; }
        };
        $user->id = $userId;

        // assign user discount with usage_cap = 1
        $ud = UserDiscount::create([
            'discount_id' => $d->id,
            'user_type' => get_class($user),
            'user_id' => $user->getKey(),
            'usage_cap' => 1,
            'usage_count' => 0
        ]);

        $service = $this->app->make(DiscountService::class);

        // first apply: should apply 50% to 100 => final 50
        $res1 = $service->apply($user, 100.00, \Illuminate\Support\Collection::make([$ud->fresh()]));
        $this->assertEquals(50.00, $res1['final']);
        $this->assertEquals(1, \DB::table('user_discounts')->where('id', $ud->id)->value('usage_count'));

        // second apply: usage_cap reached -> no effect, final remains 100
        $res2 = $service->apply($user, 100.00, \Illuminate\Support\Collection::make([$ud->fresh()]));
        // since usage cap reached, applied = false, final = base (100)
        $this->assertEquals(100.00, $res2['final']);
        $this->assertEquals(1, \DB::table('user_discounts')->where('id', $ud->id)->value('usage_count'));
    }
}
