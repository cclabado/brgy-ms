<?php

namespace App\Livewire;

use App\Models\BarangayOfficial;
use App\Models\Blotter;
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
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

class Dashboard extends Component
{
    public function render()
    {
        $role = auth()->user()->getRoleNames()->first() ?? 'Staff';
        $data = match ($role) {
            'Admin' => $this->adminData(),
            'Captain' => $this->captainData(),
            'Secretary' => $this->secretaryData(),
            'Treasurer' => $this->treasurerData(),
            'BHW' => $this->healthWorkerData(),
            default => [],
        };

        return view('livewire.dashboard', $data + [
            'role' => $role,
            'dashboardMeta' => $this->dashboardMeta($role),
        ])->layout('components.layouts.app', ['title' => $role.' Dashboard']);
    }

    private function adminData(): array
    {
        $residents = Resident::all();

        return $this->populationData($residents) + [
            'householdCount' => Household::count(),
            'activeOfficials' => BarangayOfficial::where('status', 'Active')->count(),
            'openCases' => Blotter::whereNotIn('status', ['Resolved', 'Referred'])->count()
                + Complaint::whereNotIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->count()
                + IncidentReport::whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'pendingServices' => Certificate::whereIn('status', ['Pending', 'Approved'])->count()
                + BusinessPermit::whereIn('status', ['Pending', 'For Inspection', 'Approved'])->count(),
            'treasuryToday' => FeeCollection::whereDate('collected_at', today())->sum('amount'),
            'treasuryMonth' => FeeCollection::whereBetween('collected_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            'staffAccounts' => User::count(),
            'healthCoverage' => $this->healthCoverage(),
            'recentActivities' => Activity::with('causer')->latest()->limit(6)->get(),
            'recentResidents' => Resident::latest()->limit(5)->get(),
        ];
    }

    private function captainData(): array
    {
        $residents = Resident::all();

        return $this->populationData($residents) + [
            'householdCount' => Household::count(),
            'activeOfficials' => BarangayOfficial::where('status', 'Active')->count(),
            'activeBlotters' => Blotter::whereNotIn('status', ['Resolved', 'Referred'])->count(),
            'openComplaints' => Complaint::whereNotIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->count(),
            'activeIncidents' => IncidentReport::whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'pendingDocuments' => Certificate::whereIn('status', ['Pending', 'Approved'])->count(),
            'pendingPermits' => BusinessPermit::whereIn('status', ['Pending', 'For Inspection', 'Approved'])->count(),
            'activePermits' => BusinessPermit::where('status', 'Released')->whereDate('valid_until', '>=', today())->count(),
            'treasuryToday' => FeeCollection::whereDate('collected_at', today())->sum('amount'),
            'upcomingHearings' => Blotter::whereNotNull('hearing_date')->whereDate('hearing_date', '>=', today())->orderBy('hearing_date')->limit(5)->get(),
            'recentComplaints' => Complaint::latest('filed_at')->limit(5)->get(),
        ];
    }

    private function secretaryData(): array
    {
        return [
            'residentCount' => Resident::count(),
            'newResidentsMonth' => Resident::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'householdCount' => Household::count(),
            'pendingClearances' => Certificate::where('document_category', 'Clearance')->whereIn('status', ['Pending', 'Approved'])->count(),
            'pendingCertificates' => Certificate::where('document_category', 'Certificate')->whereIn('status', ['Pending', 'Approved'])->count(),
            'pendingPermits' => BusinessPermit::whereIn('status', ['Pending', 'For Inspection', 'Approved'])->count(),
            'issuedToday' => Certificate::whereDate('released_at', today())->count(),
            'openCases' => Complaint::whereNotIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->count()
                + IncidentReport::whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'recentDocuments' => Certificate::with('resident')->latest('requested_at')->limit(6)->get(),
            'recentResidents' => Resident::latest()->limit(5)->get(),
        ];
    }

    private function treasurerData(): array
    {
        return [
            'treasuryToday' => FeeCollection::whereDate('collected_at', today())->sum('amount'),
            'treasuryMonth' => FeeCollection::whereBetween('collected_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            'transactionsToday' => FeeCollection::whereDate('collected_at', today())->count(),
            'transactionsMonth' => FeeCollection::whereBetween('collected_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'unpaidPermits' => BusinessPermit::where('payment_status', 'Unpaid')->whereNotIn('status', ['Rejected', 'Expired'])->count(),
            'unpaidDocuments' => Certificate::where('amount', '>', 0)->whereDoesntHave('feeCollection')->whereNotIn('status', ['Cancelled'])->count(),
            'recentCollections' => FeeCollection::with(['certificate', 'businessPermit'])->latest('collected_at')->latest('id')->limit(7)->get(),
        ];
    }

    private function healthWorkerData(): array
    {
        $residentCount = Resident::where('status', 'Active')->count();
        $profileCount = HealthProfile::count();
        $recentNutrition = NutritionRecord::with('resident')->latest('measured_at')->latest('id')->limit(7)->get();
        $classifications = NutritionRecord::whereDate('measured_at', '>=', today()->subDays(30))->get()
            ->groupBy(fn (NutritionRecord $record) => $record->classification ?: 'Unclassified')->map->count();

        return [
            'residentCount' => $residentCount,
            'healthProfiles' => $profileCount,
            'coveragePercent' => $residentCount ? round(($profileCount / $residentCount) * 100) : 0,
            'nutritionToday' => NutritionRecord::whereDate('measured_at', today())->count(),
            'nutritionMonth' => NutritionRecord::whereBetween('measured_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'dueCheckups' => HealthProfile::whereNull('last_checkup_at')->orWhereDate('last_checkup_at', '<', today()->subMonths(6))->count(),
            'unprofiledResidents' => max(0, $residentCount - $profileCount),
            'recentNutrition' => $recentNutrition,
            'classifications' => $classifications,
        ];
    }

    private function populationData($residents): array
    {
        $ageGroups = collect([
            '0–12' => fn ($age) => $age <= 12,
            '13–19' => fn ($age) => $age >= 13 && $age <= 19,
            '20–40' => fn ($age) => $age >= 20 && $age <= 40,
            '41–59' => fn ($age) => $age >= 41 && $age <= 59,
            '60+' => fn ($age) => $age >= 60,
        ])->map(fn ($matches, $label) => ['label' => $label, 'count' => $residents->filter(fn (Resident $resident) => $matches($resident->birth_date->age))->count()])->values();

        return [
            'residentCount' => $residents->count(),
            'seniorCount' => $residents->filter->is_senior->count(),
            'pwdCount' => $residents->filter->is_pwd->count(),
            'ageGroups' => $ageGroups,
            'maxAgeCount' => max(1, (int) $ageGroups->max('count')),
        ];
    }

    private function healthCoverage(): int
    {
        $residentCount = Resident::where('status', 'Active')->count();
        return $residentCount ? (int) round((HealthProfile::count() / $residentCount) * 100) : 0;
    }

    private function dashboardMeta(string $role): array
    {
        return match ($role) {
            'Admin' => ['eyebrow' => 'System Administration', 'title' => 'Administrative Command Center', 'description' => 'System-wide operations, access, records, finance, and service delivery.'],
            'Captain' => ['eyebrow' => 'Executive Governance', 'title' => 'Governance Command Center', 'description' => 'Community conditions, priority cases, services, and barangay performance.'],
            'Secretary' => ['eyebrow' => 'Records & Public Service', 'title' => 'Records and Service Desk', 'description' => 'Daily registry work, document requests, permits, and constituent services.'],
            'Treasurer' => ['eyebrow' => 'Financial Accountability', 'title' => 'Treasury Collection Workspace', 'description' => 'Collections, pending payments, official receipts, and daily totals.'],
            'BHW' => ['eyebrow' => 'Barangay Health Services', 'title' => 'Health and Nutrition Workspace', 'description' => 'Health coverage, follow-up priorities, and nutrition monitoring.'],
            default => ['eyebrow' => 'Barangay Operations', 'title' => 'Staff Dashboard', 'description' => 'Your authorized barangay workspace.'],
        };
    }
}
