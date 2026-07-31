<?php

namespace App\Livewire;

use App\Services\AnalyticsService;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class Analytics extends Component
{
    #[Url] public string $period = 'year';
    #[Url] public string $dateFrom = '';
    #[Url] public string $dateTo = '';
    #[Url] public string $purok = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('analytics.view'), 403);
        if (! $this->dateFrom || ! $this->dateTo) $this->applyPeriod();
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') $this->applyPeriod();
    }

    public function resetFilters(): void
    {
        $this->period = 'year';
        $this->purok = '';
        $this->applyPeriod();
    }

    private function applyPeriod(): void
    {
        [$from, $to] = match ($this->period) {
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
            'quarter' => [now()->startOfQuarter(), now()->endOfQuarter()],
            'last12' => [now()->subMonths(11)->startOfMonth(), now()->endOfMonth()],
            default => [now()->startOfYear(), now()->endOfYear()],
        };
        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    public function render(AnalyticsService $analytics)
    {
        abort_unless(auth()->user()->can('analytics.view'), 403);
        $from = Carbon::parse($this->dateFrom ?: now()->startOfYear()->toDateString());
        $to = Carbon::parse($this->dateTo ?: now()->endOfYear()->toDateString());
        if ($from->gt($to)) [$from, $to] = [$to, $from];

        return view('livewire.analytics', $analytics->report(auth()->user(), $from, $to, $this->purok ?: null) + [
            'puroks' => $analytics->puroks(),
        ])->layout('components.layouts.app', ['title' => 'Data Analytics']);
    }
}
