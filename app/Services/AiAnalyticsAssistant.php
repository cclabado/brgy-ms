<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiAnalyticsAssistant
{
    public function __construct(private readonly AnalyticsService $analytics, private readonly OpenAiCredentialStore $credentials) {}

    public function configured(): bool
    {
        return $this->credentials->configured();
    }

    /** @return array{answer:string, model:string, response_id:?string, usage:array} */
    public function ask(User $user, string $question, Carbon $from, Carbon $to, ?string $purok = null): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('The AI assistant is not configured yet. Ask an administrator to add an OpenAI API key.');
        }

        $report = $this->analytics->report($user, $from, $to, $purok);
        $context = [
            'scope' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'purok' => $purok ?: 'All puroks'],
            'overview' => $report['overview'],
            'sections' => $report['sections'],
            'data_quality' => $report['quality'],
        ];

        try {
            $response = Http::baseUrl(config('services.openai.url'))
                ->withToken($this->credentials->key())
                ->acceptJson()->timeout(60)->retry(2, 500)
                ->post('/responses', [
                    'model' => config('services.openai.model'),
                    'store' => false,
                    'safety_identifier' => hash_hmac('sha256', 'bms-user-'.$user->getKey(), config('app.key')),
                    'reasoning' => ['effort' => config('services.openai.reasoning_effort')],
                    'text' => ['verbosity' => 'low'],
                    'max_output_tokens' => 900,
                    'instructions' => $this->instructions(),
                    'input' => "STAFF QUESTION:\n{$question}\n\nAUTHORIZED AGGREGATE DATA (JSON):\n".json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ])->throw()->json();
        } catch (ConnectionException|RequestException) {
            throw new RuntimeException('The AI service could not be reached. Please try again later.');
        }

        $answer = collect(data_get($response, 'output', []))
            ->where('type', 'message')
            ->flatMap(fn (array $item) => $item['content'] ?? [])
            ->where('type', 'output_text')->pluck('text')->filter()->implode("\n\n");

        if (blank($answer)) throw new RuntimeException('The AI service returned no readable answer. Please try again.');

        return [
            'answer' => $answer,
            'model' => (string) data_get($response, 'model', config('services.openai.model')),
            'response_id' => data_get($response, 'id'),
            'usage' => (array) data_get($response, 'usage', []),
        ];
    }

    private function instructions(): string
    {
        return <<<'PROMPT'
You are the privacy-safe operational insights assistant for a Philippine Barangay Management System.

Use only the supplied authorized aggregate data. Never infer, identify, rank, profile, or speculate about an individual resident. Never ask for names, birthdates, contact details, addresses, medical records, or other personal data. Do not provide legal, medical, or eligibility decisions. If the data is insufficient, say so clearly.

Answer in concise plain text using these labels when useful: Summary, Key observations, Suggested actions, Caveat. State the reporting scope behind the answer. Distinguish observed facts from suggestions. Treat forecasts as uncertain and do not invent trends that are absent from the supplied data.
PROMPT;
    }
}
