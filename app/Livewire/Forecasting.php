<?php

namespace App\Livewire;

use App\Services\ForecastService;
use Livewire\Attributes\Url;
use Livewire\Component;

class Forecasting extends Component
{
    #[Url] public int $window = 12;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('forecast.view'), 403);
    }

    public function updatedWindow(): void
    {
        if (! in_array($this->window, [12, 18, 24], true)) $this->window = 12;
    }

    public function render(ForecastService $forecast)
    {
        abort_unless(auth()->user()->can('forecast.view'), 403);
        return view('livewire.forecasting', $forecast->report(auth()->user(), $this->window))
            ->layout('components.layouts.app', ['title' => 'Forecasting']);
    }
}
