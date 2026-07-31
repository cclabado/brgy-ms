<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\User;
use App\Services\ForecastService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForecastingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-07-31 10:00:00');
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_forecasts_are_scoped_to_the_users_analytics_domains(): void
    {
        $treasurer = User::role('Treasurer')->firstOrFail();
        $response = $this->actingAs($treasurer)->get('/forecasting')->assertOk();
        $response->assertSee('Treasury collections')->assertDontSee('Cases and complaints')->assertDontSee('Nutrition monitoring');

        $bhw = User::role('BHW')->firstOrFail();
        $this->actingAs($bhw)->get('/forecasting')->assertOk()->assertSee('Nutrition monitoring')->assertDontSee('Treasury collections');
    }

    public function test_six_active_months_are_required_before_projection(): void
    {
        $treasurer = User::role('Treasurer')->firstOrFail();
        foreach (range(1, 5) as $month) {
            FeeCollection::create([
                'receipt_no' => 'SHORT-'.$month, 'payer_name' => 'Aggregate Test', 'fee_type' => 'Test Fee',
                'amount' => $month * 1000, 'payment_method' => 'Cash',
                'collected_at' => now()->startOfMonth()->subMonths($month), 'collected_by' => $treasurer->id,
            ]);
        }

        $forecast = app(ForecastService::class)->report($treasurer)['forecasts']['treasury'];
        $this->assertSame('insufficient', $forecast['status']);
        $this->assertSame(5, $forecast['activeMonths']);
        $this->assertTrue($forecast['forecast']->isEmpty());
    }

    public function test_monthly_aggregate_trend_produces_a_bounded_three_month_outlook(): void
    {
        $treasurer = User::role('Treasurer')->firstOrFail();
        foreach (range(1, 9) as $index) {
            FeeCollection::create([
                'receipt_no' => 'TREND-'.$index, 'payer_name' => 'Aggregate Test', 'fee_type' => 'Test Fee',
                'amount' => $index * 1000, 'payment_method' => 'Cash',
                'collected_at' => now()->startOfMonth()->subMonths(10 - $index), 'collected_by' => $treasurer->id,
            ]);
        }

        $forecast = app(ForecastService::class)->report($treasurer)['forecasts']['treasury'];
        $this->assertSame('ready', $forecast['status']);
        $this->assertCount(3, $forecast['forecast']);
        $this->assertSame(['Jul 25', 'Aug 25', 'Sep 25', 'Oct 25', 'Nov 25', 'Dec 25', 'Jan 26', 'Feb 26', 'Mar 26', 'Apr 26', 'May 26', 'Jun 26'], $forecast['history']->pluck('label')->all());
        $this->assertSame('Jul 26', $forecast['forecast']->first()['label']);
        $this->assertGreaterThan(0, $forecast['forecast']->first()['value']);
        $this->assertLessThanOrEqual(18000, $forecast['forecast']->max('value'));
        $this->assertContains($forecast['confidence'], ['Low', 'Moderate', 'High']);
    }

    public function test_forecasting_route_respects_changeable_module_access(): void
    {
        $treasurer = User::role('Treasurer')->firstOrFail();
        $treasurer->getRoleNames()->each(fn (string $role) => $treasurer->removeRole($role));
        $treasurer->assignRole('Treasurer');
        $treasurer->roles()->first()->revokePermissionTo('forecast.view');

        $this->actingAs($treasurer)->get('/forecasting')->assertForbidden();
    }
}
