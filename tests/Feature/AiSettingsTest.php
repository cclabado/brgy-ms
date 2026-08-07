<?php

namespace Tests\Feature;

use App\Livewire\AiInsights;
use App\Livewire\AiSettings;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\OpenAiCredentialStore;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_administrators_can_open_ai_settings(): void
    {
        $admin = User::role('Admin')->firstOrFail();
        $this->actingAs($admin)->get('/ai-settings')->assertOk()->assertSee('AI Configuration');

        foreach (['Captain', 'Secretary', 'Treasurer', 'BHW'] as $role) {
            $this->actingAs(User::role($role)->firstOrFail())->get('/ai-settings')->assertForbidden();
        }
    }

    public function test_admin_can_save_an_encrypted_key_without_rendering_or_logging_it(): void
    {
        $admin = User::role('Admin')->firstOrFail();
        $secret = 'sk-'.str_repeat('a', 40);

        Livewire::actingAs($admin)->test(AiSettings::class)
            ->set('apiKey', $secret)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('apiKey', '')
            ->assertSee('••••aaaa')
            ->assertDontSee($secret);

        $rawValue = DB::table('system_settings')->where('key', OpenAiCredentialStore::SETTING_KEY)->value('value');
        $this->assertNotSame($secret, $rawValue);
        $this->assertStringNotContainsString($secret, $rawValue);
        $this->assertSame($secret, SystemSetting::where('key', OpenAiCredentialStore::SETTING_KEY)->firstOrFail()->value);

        $activity = Activity::where('description', 'OpenAI API key updated')->firstOrFail();
        $this->assertStringNotContainsString($secret, $activity->toJson());
        $this->assertFalse((bool) data_get($activity->properties, 'secret_logged'));
    }

    public function test_database_key_overrides_environment_key_for_ai_requests(): void
    {
        config(['services.openai.key' => 'sk-'.str_repeat('e', 40)]);
        $admin = User::role('Admin')->firstOrFail();
        $databaseKey = 'sk-'.str_repeat('d', 40);
        app(OpenAiCredentialStore::class)->store($databaseKey, $admin);

        Http::fake(['api.openai.com/*' => Http::response([
            'id' => 'resp_db_key', 'model' => 'gpt-5.6-terra',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Aggregate response.']]]],
            'usage' => [],
        ])]);

        $treasurer = User::role('Treasurer')->firstOrFail();
        Livewire::actingAs($treasurer)->test(AiInsights::class)
            ->set('question', 'Summarize aggregate treasury collection performance.')
            ->call('ask')->assertHasNoErrors()->assertSet('answer', 'Aggregate response.');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer '.$databaseKey));
    }

    public function test_removing_database_key_restores_environment_fallback(): void
    {
        $fallback = 'sk-'.str_repeat('e', 40);
        config(['services.openai.key' => $fallback]);
        $admin = User::role('Admin')->firstOrFail();
        app(OpenAiCredentialStore::class)->store('sk-'.str_repeat('d', 40), $admin);

        Livewire::actingAs($admin)->test(AiSettings::class)->call('remove')->assertHasNoErrors()->assertSee('Server environment fallback');

        $this->assertDatabaseMissing('system_settings', ['key' => OpenAiCredentialStore::SETTING_KEY]);
        $this->assertSame($fallback, app(OpenAiCredentialStore::class)->key());
        $this->assertDatabaseHas('activity_log', ['description' => 'OpenAI API key removed']);
    }

    public function test_invalid_key_is_rejected_without_storage(): void
    {
        $admin = User::role('Admin')->firstOrFail();
        Livewire::actingAs($admin)->test(AiSettings::class)->set('apiKey', 'not-an-api-key')->call('save')->assertHasErrors('apiKey');
        $this->assertDatabaseCount('system_settings', 0);
    }
}
