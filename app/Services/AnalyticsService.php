<?php

namespace App\Services;

use App\Models\BusinessPermit;
use App\Models\Certificate;
use App\Models\Complaint;
use App\Models\FeeCollection;
use App\Models\HealthProfile;
use App\Models\Household;
use App\Models\IncidentReport;
use App\Models\NutritionRecord;
use App\Models\Resident;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function report(User $user, Carbon $from, Carbon $to, ?string $purok = null): array
    {
        $sections = [];

        if ($user->can('analytics.residents')) $sections['residents'] = $this->residentAnalytics($purok);
        if ($user->can('analytics.cases')) $sections['cases'] = $this->caseAnalytics($from, $to, $purok);
        if ($user->can('analytics.services')) $sections['services'] = $this->serviceAnalytics($from, $to, $purok);
        if ($user->can('analytics.treasury')) $sections['treasury'] = $this->treasuryAnalytics($from, $to);
        if ($user->can('analytics.health')) $sections['health'] = $this->healthAnalytics($from, $to, $purok);

        return [
            'scope' => ['from' => $from, 'to' => $to, 'purok' => $purok],
            'sections' => $sections,
            'overview' => $this->overview($sections),
            'quality' => $user->can('analytics.manage') ? $this->dataQuality() : [],
            'generatedAt' => now(),
        ];
    }

    public function puroks(): Collection
    {
        return Resident::whereNotNull('purok')->where('purok', '<>', '')->distinct()->orderBy('purok')->pluck('purok');
    }

    private function residentAnalytics(?string $purok): array
    {
        $residents = Resident::where('status', 'Active')->when($purok, fn (Builder $query) => $query->where('purok', $purok))->get();
        $ageGroups = collect(['0–12' => [0, 12], '13–19' => [13, 19], '20–39' => [20, 39], '40–59' => [40, 59], '60+' => [60, 200]])
            ->map(fn (array $range) => $residents->filter(fn (Resident $resident) => $resident->birth_date && $resident->birth_date->age >= $range[0] && $resident->birth_date->age <= $range[1])->count());
        $purokCounts = Resident::where('status', 'Active')->selectRaw('purok, count(*) as total')->groupBy('purok')->orderByDesc('total')->pluck('total', 'purok');

        return [
            'total' => $residents->count(),
            'households' => Household::when($purok, fn (Builder $query) => $query->where('purok', $purok))->count(),
            'voters' => $residents->where('is_voter', true)->count(),
            'seniors' => $residents->filter->is_senior->count(),
            'pwd' => $residents->filter->is_pwd->count(),
            'sex' => $residents->groupBy('sex')->map->count()->sortDesc(),
            'ageGroups' => $ageGroups,
            'puroks' => $purokCounts,
        ];
    }

    private function caseAnalytics(Carbon $from, Carbon $to, ?string $purok): array
    {
        $incidents = IncidentReport::whereBetween('occurred_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($purok, fn (Builder $query) => $query->where('location', 'like', "%{$purok}%"))->get();
        $complaints = Complaint::whereBetween('filed_at', [$from->toDateString(), $to->toDateString()])
            ->when($purok, fn (Builder $query) => $query->where('location', 'like', "%{$purok}%"))->get();
        $resolvedIncidents = $incidents->whereIn('status', ['Resolved', 'Closed']);
        $resolvedComplaints = $complaints->whereIn('status', ['Resolved', 'Dismissed', 'Endorsed']);

        return [
            'incidents' => $incidents->count(),
            'complaints' => $complaints->count(),
            'resolved' => $resolvedIncidents->count() + $resolvedComplaints->count(),
            'resolutionRate' => ($incidents->count() + $complaints->count()) ? round((($resolvedIncidents->count() + $resolvedComplaints->count()) / ($incidents->count() + $complaints->count())) * 100) : 0,
            'avgIncidentHours' => round((float) $resolvedIncidents->filter->resolved_at->avg(fn (IncidentReport $incident) => $incident->occurred_at->diffInHours($incident->resolved_at)), 1),
            'incidentTypes' => $incidents->groupBy('incident_type')->map->count()->sortDesc()->take(6),
            'complaintCategories' => $complaints->groupBy('category')->map->count()->sortDesc()->take(6),
            'severity' => $incidents->groupBy('severity')->map->count(),
        ];
    }

    private function serviceAnalytics(Carbon $from, Carbon $to, ?string $purok): array
    {
        $documents = Certificate::whereBetween('requested_at', [$from->toDateString(), $to->toDateString()])
            ->when($purok, fn (Builder $query) => $query->whereHas('resident', fn (Builder $query) => $query->where('purok', $purok)))->get();
        $permits = BusinessPermit::whereBetween('application_date', [$from->toDateString(), $to->toDateString()])
            ->when($purok, fn (Builder $query) => $query->whereHas('owner', fn (Builder $query) => $query->where('purok', $purok)))->get();
        $releasedDocuments = $documents->where('status', 'Released')->filter->released_at;

        return [
            'documents' => $documents->count(),
            'releasedDocuments' => $releasedDocuments->count(),
            'pendingDocuments' => $documents->whereIn('status', ['Pending', 'Approved'])->count(),
            'avgDocumentDays' => round((float) $releasedDocuments->avg(fn (Certificate $document) => $document->requested_at->diffInDays($document->released_at)), 1),
            'documentTypes' => $documents->groupBy('type')->map->count()->sortDesc()->take(7),
            'permits' => $permits->count(),
            'releasedPermits' => $permits->where('status', 'Released')->count(),
            'pendingPermits' => $permits->whereIn('status', ['Pending', 'For Inspection', 'Approved'])->count(),
            'permitTypes' => $permits->groupBy('business_type')->map->count()->sortDesc()->take(7),
        ];
    }

    private function treasuryAnalytics(Carbon $from, Carbon $to): array
    {
        $collections = FeeCollection::whereBetween('collected_at', [$from->toDateString(), $to->toDateString()])->get();
        $monthly = $collections->groupBy(fn (FeeCollection $collection) => $collection->collected_at->format('Y-m'))
            ->map(fn (Collection $items) => (float) $items->sum('amount'))->sortKeys();

        return [
            'total' => (float) $collections->sum('amount'),
            'transactions' => $collections->count(),
            'average' => round((float) $collections->avg('amount'), 2),
            'methods' => $collections->groupBy('payment_method')->map(fn (Collection $items) => (float) $items->sum('amount'))->sortDesc(),
            'feeTypes' => $collections->groupBy('fee_type')->map(fn (Collection $items) => (float) $items->sum('amount'))->sortDesc()->take(7),
            'monthly' => $monthly,
            'unpaidDocuments' => Certificate::where('amount', '>', 0)->whereDoesntHave('feeCollection')->whereNotIn('status', ['Cancelled'])->count(),
            'unpaidPermits' => BusinessPermit::where('payment_status', 'Unpaid')->whereNotIn('status', ['Rejected', 'Expired'])->count(),
        ];
    }

    private function healthAnalytics(Carbon $from, Carbon $to, ?string $purok): array
    {
        $residentQuery = Resident::where('status', 'Active')->when($purok, fn (Builder $query) => $query->where('purok', $purok));
        $residentIds = (clone $residentQuery)->pluck('id');
        $residentCount = $residentIds->count();
        $profiles = HealthProfile::whereIn('resident_id', $residentIds)->get();
        $nutrition = NutritionRecord::whereIn('resident_id', $residentIds)->whereBetween('measured_at', [$from->toDateString(), $to->toDateString()])->get();

        return [
            'residents' => $residentCount,
            'profiles' => $profiles->count(),
            'coverage' => $residentCount ? round(($profiles->count() / $residentCount) * 100) : 0,
            'dueCheckups' => $profiles->filter(fn (HealthProfile $profile) => ! $profile->last_checkup_at || $profile->last_checkup_at->lt(today()->subMonths(6)))->count(),
            'nutritionRecords' => $nutrition->count(),
            'classifications' => $nutrition->groupBy(fn (NutritionRecord $record) => $record->classification ?: 'Unclassified')->map->count()->sortDesc(),
        ];
    }

    private function overview(array $sections): array
    {
        return [
            'residents' => data_get($sections, 'residents.total'),
            'cases' => data_get($sections, 'cases.incidents', 0) + data_get($sections, 'cases.complaints', 0),
            'services' => data_get($sections, 'services.documents', 0) + data_get($sections, 'services.permits', 0),
            'collections' => data_get($sections, 'treasury.total'),
            'healthCoverage' => data_get($sections, 'health.coverage'),
        ];
    }

    private function dataQuality(): array
    {
        $residents = Resident::where('status', 'Active')->get();
        $duplicates = $residents->groupBy(fn (Resident $resident) => mb_strtolower($resident->full_name).'|'.$resident->birth_date?->format('Y-m-d'))->filter(fn (Collection $group) => $group->count() > 1)->sum(fn (Collection $group) => $group->count());

        return [
            ['label' => 'Possible duplicate residents', 'count' => $duplicates, 'level' => $duplicates ? 'warning' : 'clear', 'route' => 'residents'],
            ['label' => 'Residents without households', 'count' => Resident::where('status', 'Active')->whereNull('household_id')->count(), 'level' => 'warning', 'route' => 'households'],
            ['label' => 'Missing contact numbers', 'count' => Resident::where('status', 'Active')->whereNull('contact_number')->count(), 'level' => 'notice', 'route' => 'residents'],
            ['label' => 'Missing health profiles', 'count' => Resident::where('status', 'Active')->whereDoesntHave('healthProfile')->count(), 'level' => 'notice', 'route' => 'health'],
            ['label' => 'Cases open over 30 days', 'count' => IncidentReport::whereNotIn('status', ['Resolved', 'Closed'])->where('occurred_at', '<', now()->subDays(30))->count() + Complaint::whereNotIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->where('filed_at', '<', today()->subDays(30))->count(), 'level' => 'critical', 'route' => 'incidents'],
            ['label' => 'Uncollected document fees', 'count' => Certificate::where('amount', '>', 0)->whereDoesntHave('feeCollection')->whereNotIn('status', ['Cancelled'])->count(), 'level' => 'notice', 'route' => 'treasury'],
        ];
    }
}
