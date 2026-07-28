<?php

namespace App\Livewire;

use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class AuditLog extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $logName = '';
    #[Url] public string $event = '';
    #[Url] public string $actor = '';
    #[Url] public string $dateFrom = '';
    #[Url] public string $dateTo = '';
    public ?int $viewingId = null;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedLogName(): void { $this->resetPage(); }
    public function updatedEvent(): void { $this->resetPage(); }
    public function updatedActor(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->reset(['search', 'logName', 'event', 'actor', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function viewActivity(int $id): void
    {
        $this->authorizeView();
        $this->viewingId = Activity::findOrFail($id)->id;
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()->can('audit.view'), 403);
    }

    public function render()
    {
        $this->authorizeView();

        $query = Activity::with('causer')
            ->when($this->search, fn ($query) => $query->where(function ($query) {
                $query->where('description', 'like', "%{$this->search}%")
                    ->orWhere('subject_type', 'like', "%{$this->search}%")
                    ->orWhere('log_name', 'like', "%{$this->search}%")
                    ->orWhereHasMorph('causer', [User::class], fn ($query) => $query
                        ->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%"));
            }))
            ->when($this->logName, fn ($query) => $query->where('log_name', $this->logName))
            ->when($this->event, fn ($query) => $query->where('event', $this->event))
            ->when($this->actor, fn ($query) => $query->where('causer_type', User::class)->where('causer_id', $this->actor))
            ->when($this->dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo));

        return view('livewire.audit-log', [
            'activities' => (clone $query)->latest()->paginate(15),
            'filteredCount' => (clone $query)->count(),
            'totalActivities' => Activity::count(),
            'activitiesToday' => Activity::whereDate('created_at', today())->count(),
            'activitiesThisWeek' => Activity::where('created_at', '>=', now()->startOfWeek())->count(),
            'activeActors' => Activity::whereNotNull('causer_id')->where('created_at', '>=', now()->subDays(30))->distinct('causer_id')->count('causer_id'),
            'logNames' => Activity::whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name'),
            'events' => Activity::whereNotNull('event')->distinct()->orderBy('event')->pluck('event'),
            'actors' => User::whereIn('id', Activity::where('causer_type', User::class)->whereNotNull('causer_id')->select('causer_id'))->orderBy('name')->get(['id', 'name']),
            'viewingActivity' => $this->viewingId ? Activity::with(['causer', 'subject'])->find($this->viewingId) : null,
        ])->layout('components.layouts.app', ['title' => 'Audit Trail']);
    }
}
