<div class="page ai-settings-page">
    <div class="page-heading ai-settings-heading">
        <div><p>System Administration</p><h1>AI Configuration</h1><span>Manage the server-side credential used by the AI Insights Assistant.</span></div>
        <div class="ai-settings-admin-badge"><x-heroicon-o-lock-closed /><span>Administrator only</span></div>
    </div>

    @if(session('success'))<div class="alert">{{ session('success') }}</div>@endif

    <div class="ai-settings-grid">
        <section class="panel ai-key-panel">
            <div class="ai-key-head"><div><span>OpenAI connection</span><h2>API credential</h2></div><b class="{{ $credentialStatus['configured'] ? 'configured' : '' }}"><i></i>{{ $credentialStatus['configured'] ? 'Configured' : 'Not configured' }}</b></div>
            <div class="ai-key-status">
                <div><span>Active source</span><strong>{{ $credentialStatus['source'] }}</strong></div>
                <div><span>Stored key</span><strong>{{ $credentialStatus['hint'] ?: 'None' }}</strong></div>
                <div><span>Model</span><strong>{{ $model }}</strong></div>
                <div><span>Last changed</span><strong>{{ $credentialStatus['updatedAt'] ? $credentialStatus['updatedAt']->format('M d, Y · h:i A') : 'Environment managed' }}</strong>@if($credentialStatus['updatedBy'])<small>by {{ $credentialStatus['updatedBy'] }}</small>@endif</div>
            </div>

            <form wire:submit="save" class="ai-key-form" x-data="{ showKey: false }">
                <div class="ai-key-form-copy"><strong>{{ $credentialStatus['stored'] ? 'Replace API key' : 'Add API key' }}</strong><span>Saving a key here overrides the environment value. The existing secret is never loaded into this form.</span></div>
                <label><span>New OpenAI API key</span><div><input :type="showKey ? 'text' : 'password'" wire:model="apiKey" autocomplete="new-password" spellcheck="false" placeholder="sk-••••••••••••••••••••"><button type="button" @click="showKey = !showKey" :aria-label="showKey ? 'Hide API key' : 'Show API key'"><x-heroicon-o-eye x-show="!showKey" /><x-heroicon-o-eye-slash x-show="showKey" x-cloak /></button></div>@error('apiKey')<em>{{ $message }}</em>@enderror</label>
                <div class="ai-key-actions"><span><x-heroicon-o-shield-check /> Encrypted with the application key before database storage.</span><button class="primary-button" type="submit" wire:loading.attr="disabled"><x-heroicon-o-key /><span wire:loading.remove wire:target="save">Save secure key</span><span wire:loading wire:target="save">Encrypting…</span></button></div>
            </form>

            @if($credentialStatus['stored'])<div class="ai-key-danger"><div><strong>Remove admin-managed key</strong><span>{{ filled(config('services.openai.key')) ? 'The environment fallback will become active.' : 'AI-generated answers will be disabled.' }}</span></div><button type="button" wire:click="remove" wire:confirm="Remove the admin-managed OpenAI API key?" class="secondary-button">Remove key</button></div>@endif
        </section>

        <aside class="panel ai-security-panel">
            <div><x-heroicon-o-shield-check /></div><h2>Credential safeguards</h2>
            <ul><li>The key stays on the Laravel backend.</li><li>The saved value is encrypted at rest.</li><li>Only the last four characters are displayed.</li><li>The key is excluded from audit-log content.</li><li>Only Admin accounts can open this page.</li></ul>
            <p><strong>Production requirement</strong><span>Use HTTPS, protect and back up <code>APP_KEY</code>, restrict the OpenAI project key, and rotate it if exposure is suspected.</span></p>
            <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener noreferrer"><x-heroicon-o-arrow-top-right-on-square /> Open OpenAI API Keys</a>
        </aside>
    </div>
</div>
