<?php

namespace Tests\Feature;

use App\Livewire\AiInsights;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AiInsightsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_each_staff_role_can_open_role_scoped_ai_insights(): void
    {
        foreach (['Admin', 'Captain', 'Secretary', 'Treasurer', 'BHW'] as $role) {
            $user = User::role($role)->firstOrFail();
            $this->actingAs($user)->get('/ai-insights')->assertOk()->assertSee('AI Insights Assistant');
        }
    }

    public function test_ai_request_uses_responses_api_with_only_role_scoped_aggregates(): void
    {
        config(['services.openai.key' => 'test-key', 'services.openai.model' => 'gpt-5.6-terra']);
        Http::fake([
            'api.openai.com/*' => Http::response([
                'id' => 'resp_test_123',
                'model' => 'gpt-5.6-terra',
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => 'Summary: Collections are stable.']],
                ]],
                'usage' => ['input_tokens' => 120, 'output_tokens' => 18],
            ]),
        ]);

        $treasurer = User::role('Treasurer')->firstOrFail();
        Livewire::actingAs($treasurer)->test(AiInsights::class)
            ->set('question', 'Explain collection performance for this reporting period.')
            ->call('ask')
            ->assertHasNoErrors()
            ->assertSet('answer', 'Summary: Collections are stable.');

        Http::assertSent(function ($request) {
            $payload = $request->data();
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $payload['store'] === false
                && $payload['model'] === 'gpt-5.6-terra'
                && str_contains($payload['input'], '"treasury"')
                && ! str_contains($payload['input'], '"residents":{')
                && strlen($payload['safety_identifier']) === 64;
        });

        $activity = Activity::where('log_name', 'ai-insights')->firstOrFail();
        $this->assertSame('AI aggregate insight requested', $activity->description);
        $this->assertFalse((bool) data_get($activity->properties, 'content_stored'));
        $this->assertStringNotContainsString('collection performance', json_encode($activity->properties));
    }

    public function test_direct_identifiers_are_blocked_before_an_api_request(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::fake();
        $admin = User::role('Admin')->firstOrFail();

        Livewire::actingAs($admin)->test(AiInsights::class)
            ->set('question', 'Analyze the resident with email person@example.com')
            ->call('ask')
            ->assertHasErrors('question');

        Http::assertNothingSent();
    }

    public function test_missing_api_key_is_presented_as_configuration_state(): void
    {
        config(['services.openai.key' => null]);
        $admin = User::role('Admin')->firstOrFail();

        Livewire::actingAs($admin)->test(AiInsights::class)
            ->assertSee('API configuration required')
            ->set('question', 'Summarize all aggregate operational indicators.')
            ->call('ask')
            ->assertHasErrors('question');
    }
}
