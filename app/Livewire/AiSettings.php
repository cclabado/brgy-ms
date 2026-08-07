<?php

namespace App\Livewire;

use App\Services\OpenAiCredentialStore;
use Livewire\Component;

class AiSettings extends Component
{
    public string $apiKey = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
    }

    public function save(OpenAiCredentialStore $credentials): void
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
        $validated = $this->validate([
            'apiKey' => ['required', 'string', 'min:20', 'max:500', 'starts_with:sk-', 'not_regex:/\s/'],
        ], [
            'apiKey.starts_with' => 'Enter a valid OpenAI API key beginning with sk-.',
            'apiKey.not_regex' => 'The API key cannot contain spaces.',
        ]);

        $credentials->store($validated['apiKey'], auth()->user());
        $hint = '••••'.substr($validated['apiKey'], -4);
        $this->reset('apiKey');

        activity('security')->causedBy(auth()->user())->withProperties([
            'setting' => OpenAiCredentialStore::SETTING_KEY, 'key_hint' => $hint, 'secret_logged' => false,
        ])->log('OpenAI API key updated');

        session()->flash('success', 'OpenAI API key saved securely. New AI requests will use it immediately.');
    }

    public function remove(OpenAiCredentialStore $credentials): void
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
        abort_unless($credentials->status()['stored'], 404);
        $credentials->remove();
        $this->reset('apiKey');

        activity('security')->causedBy(auth()->user())->withProperties([
            'setting' => OpenAiCredentialStore::SETTING_KEY, 'fallback_active' => filled(config('services.openai.key')), 'secret_logged' => false,
        ])->log('OpenAI API key removed');

        session()->flash('success', filled(config('services.openai.key')) ? 'Admin-managed key removed. The server environment fallback is now active.' : 'OpenAI API key removed. AI answers are now disabled.');
    }

    public function render(OpenAiCredentialStore $credentials)
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
        return view('livewire.ai-settings', ['credentialStatus' => $credentials->status(), 'model' => config('services.openai.model')])
            ->layout('components.layouts.app', ['title' => 'AI Settings']);
    }
}
