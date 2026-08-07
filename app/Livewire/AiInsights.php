<?php

namespace App\Livewire;

use App\Services\AiAnalyticsAssistant;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use RuntimeException;
use Throwable;

class AiInsights extends Component
{
    public string $question = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $purok = '';
    public ?string $answer = null;
    public ?string $answerModel = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('ai.view'), 403);
        $this->dateFrom = now()->startOfYear()->toDateString();
        $this->dateTo = now()->endOfYear()->toDateString();
    }

    public function useSuggestion(string $question): void
    {
        $this->question = mb_substr($question, 0, 500);
    }

    public function ask(AiAnalyticsAssistant $assistant): void
    {
        abort_unless(auth()->user()->can('ai.view'), 403);
        $validated = $this->validate([
            'question' => ['required', 'string', 'min:8', 'max:500'],
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],
            'purok' => ['nullable', 'string', 'max:100'],
        ]);

        if ($this->containsDirectIdentifier($validated['question'])) {
            $this->addError('question', 'Remove email addresses, phone numbers, or exact birthdates. Ask only about aggregate barangay trends.');
            return;
        }

        $rateKey = 'ai-insights:'.auth()->id();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $this->addError('question', 'Request limit reached. Try again in '.RateLimiter::availableIn($rateKey).' seconds.');
            return;
        }
        RateLimiter::hit($rateKey, 60);

        try {
            $result = $assistant->ask(auth()->user(), $validated['question'], Carbon::parse($validated['dateFrom'])->startOfDay(), Carbon::parse($validated['dateTo'])->endOfDay(), $validated['purok'] ?: null);
            $this->answer = $result['answer'];
            $this->answerModel = $result['model'];

            activity('ai-insights')->causedBy(auth()->user())->withProperties([
                'scope' => ['from' => $validated['dateFrom'], 'to' => $validated['dateTo'], 'purok' => $validated['purok'] ?: null],
                'model' => $result['model'], 'response_id' => $result['response_id'], 'usage' => $result['usage'], 'content_stored' => false,
            ])->log('AI aggregate insight requested');
        } catch (RuntimeException $exception) {
            report($exception);
            $this->addError('question', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('question', 'The AI assistant is temporarily unavailable. Please try again later.');
        }
    }

    public function clearAnswer(): void
    {
        $this->answer = null;
        $this->answerModel = null;
    }

    public function render(AnalyticsService $analytics, AiAnalyticsAssistant $assistant)
    {
        return view('livewire.ai-insights', ['configured' => $assistant->configured(), 'puroks' => $analytics->puroks(), 'suggestions' => $this->suggestionsForUser()])
            ->layout('components.layouts.app', ['title' => 'AI Insights']);
    }

    private function containsDirectIdentifier(string $question): bool
    {
        return preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $question)
            || preg_match('/(?<!\d)(?:\+?63|0)?9\d{9}(?!\d)/', preg_replace('/[\s()-]/', '', $question))
            || preg_match('/\b(?:19|20)\d{2}[-\/]\d{1,2}[-\/]\d{1,2}\b/', $question);
    }

    private function suggestionsForUser(): array
    {
        $suggestions = [];
        $user = auth()->user();
        if ($user->can('analytics.residents')) $suggestions[] = 'Summarize the current population and household indicators.';
        if ($user->can('analytics.cases')) $suggestions[] = 'What public-safety issues should staff prioritize in this period?';
        if ($user->can('analytics.services')) $suggestions[] = 'Summarize document and permit processing performance.';
        if ($user->can('analytics.treasury')) $suggestions[] = 'Explain collection performance and outstanding charges.';
        if ($user->can('analytics.health')) $suggestions[] = 'What aggregate health and nutrition indicators need attention?';
        return $suggestions;
    }
}
