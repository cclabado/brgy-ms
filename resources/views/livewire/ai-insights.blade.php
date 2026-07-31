<div class="page ai-page">
    <div class="page-heading ai-page-heading">
        <div><p>Decision Support</p><h1>AI Insights Assistant</h1><span>Ask questions about the aggregate barangay indicators available to your role.</span></div>
        <div class="ai-privacy-badge"><x-heroicon-o-shield-check /><span><strong>Privacy-safe context</strong><small>No resident records are sent</small></span></div>
    </div>

    @unless($configured)<div class="ai-setup-alert"><x-heroicon-o-key /><div><strong>API configuration required</strong><span>Add <code>OPENAI_API_KEY</code> to the server environment to enable answers. The interface and access controls are ready.</span></div></div>@endunless

    <div class="ai-workspace">
        <section class="panel ai-question-panel">
            <div class="ai-panel-head"><div><span>Ask the assistant</span><h2>Analyze authorized aggregate data</h2></div><x-heroicon-o-sparkles /></div>
            <div class="ai-scope-grid">
                <label><span>From</span><input type="date" wire:model="dateFrom"></label>
                <label><span>To</span><input type="date" wire:model="dateTo"></label>
                <label><span>Purok</span><select wire:model="purok"><option value="">All puroks</option>@foreach($puroks as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select></label>
            </div>
            <form wire:submit="ask" class="ai-question-form">
                <label for="ai-question">Question</label><textarea id="ai-question" wire:model="question" maxlength="500" rows="5" placeholder="Example: Which aggregate service indicators need attention this quarter?"></textarea>
                @error('question')<em class="ai-field-error">{{ $message }}</em>@enderror @error('dateFrom')<em class="ai-field-error">{{ $message }}</em>@enderror @error('dateTo')<em class="ai-field-error">{{ $message }}</em>@enderror
                <div class="ai-form-foot"><span><x-heroicon-o-information-circle /> Do not enter names, contact details, birthdates, addresses, or medical information.</span><button class="primary-button" type="submit" wire:loading.attr="disabled" @disabled(!$configured)><x-heroicon-o-paper-airplane /><span wire:loading.remove wire:target="ask">Generate insight</span><span wire:loading wire:target="ask">Analyzing…</span></button></div>
            </form>
            @if($suggestions)<div class="ai-suggestions"><span>Suggested questions</span><div>@foreach($suggestions as $suggestion)<button type="button" wire:click="useSuggestion(@js($suggestion))">{{ $suggestion }}</button>@endforeach</div></div>@endif
        </section>
        <aside class="panel ai-policy-panel">
            <div class="ai-policy-icon"><x-heroicon-o-lock-closed /></div><h2>Responsible-use controls</h2>
            <ul><li>Role-scoped aggregate metrics only</li><li>No individual resident profiling</li><li>No automated service or medical decisions</li><li>Questions and answers are not audit-log content</li><li>Requests are rate-limited and traceable</li></ul>
            <p>AI output is advisory. Staff must verify figures in Data Analytics before acting.</p><a href="{{ route('analytics') }}"><x-heroicon-o-chart-bar-square /> Open Data Analytics</a>
        </aside>
    </div>
    @if($answer)<section class="panel ai-answer-panel"><div class="ai-answer-head"><div><span>Generated analysis</span><h2>Assistant response</h2></div><button type="button" wire:click="clearAnswer"><x-heroicon-o-x-mark /> Clear</button></div><div class="ai-answer-copy">{!! nl2br(e($answer)) !!}</div><div class="ai-answer-foot"><span><x-heroicon-o-exclamation-triangle /> Verify before use in official decisions or reports.</span><small>{{ $answerModel }}</small></div></section>@endif
</div>
