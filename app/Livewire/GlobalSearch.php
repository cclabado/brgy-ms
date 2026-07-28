<?php

namespace App\Livewire;

use App\Models\Blotter;
use App\Models\BarangayOfficial;
use App\Models\BusinessPermit;
use App\Models\Certificate;
use App\Models\Complaint;
use App\Models\FeeCollection;
use App\Models\Household;
use App\Models\IncidentReport;
use App\Models\Resident;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    #[Computed]
    public function results(): Collection
    {
        $term = trim($this->query);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $user = auth()->user();
        $results = collect();

        if ($user->can('residents.view')) {
            $results->push(...Resident::query()
                ->where(fn ($query) => $query
                    ->where('resident_no', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%"))
                ->limit(4)->get()->map(fn (Resident $resident) => [
                    'type' => 'Resident',
                    'title' => $resident->full_name,
                    'subtitle' => "{$resident->resident_no} · {$resident->purok}",
                    'url' => route('residents', ['search' => $resident->resident_no]),
                ]));
        } elseif ($user->can('health.view')) {
            $results->push(...Resident::query()
                ->where(fn ($query) => $query
                    ->where('resident_no', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%"))
                ->limit(5)->get()->map(fn (Resident $resident) => [
                    'type' => 'Health Profile',
                    'title' => $resident->full_name,
                    'subtitle' => "{$resident->resident_no} · {$resident->purok}",
                    'url' => route('health', ['search' => $resident->full_name]),
                ]));
        }

        if ($user->can('households.view')) {
            $results->push(...Household::with('head')
                ->where(fn ($query) => $query
                    ->where('household_no', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('head', fn ($head) => $head
                        ->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")))
                ->limit(3)->get()->map(fn (Household $household) => [
                    'type' => 'Household',
                    'title' => $household->household_no,
                    'subtitle' => ($household->head?->full_name ?? 'No head assigned')." · {$household->purok}",
                    'url' => route('households', ['search' => $household->household_no]),
                ]));
        }

        if ($user->can('officials.view')) {
            $results->push(...BarangayOfficial::query()
                ->where(fn ($query) => $query
                    ->where('official_no', 'like', "%{$term}%")
                    ->orWhere('full_name', 'like', "%{$term}%")
                    ->orWhere('position', 'like', "%{$term}%"))
                ->limit(3)->get()->map(fn (BarangayOfficial $official) => [
                    'type' => 'Official', 'title' => $official->full_name,
                    'subtitle' => "{$official->position} · {$official->official_no}",
                    'url' => route('officials', ['search' => $official->official_no]),
                ]));
        }

        if ($user->can('blotters.view')) {
            $results->push(...Blotter::query()
                ->where(fn ($query) => $query
                    ->where('case_no', 'like', "%{$term}%")
                    ->orWhere('complainant', 'like', "%{$term}%")
                    ->orWhere('respondent', 'like', "%{$term}%"))
                ->limit(3)->get()->map(fn (Blotter $blotter) => [
                    'type' => 'Blotter',
                    'title' => $blotter->case_no,
                    'subtitle' => "{$blotter->complainant} vs. {$blotter->respondent}",
                    'url' => route('blotters', ['search' => $blotter->case_no]),
                ]));
        }

        if ($user->can('incidents.view')) {
            $results->push(...IncidentReport::query()
                ->where(fn ($query) => $query
                    ->where('incident_no', 'like', "%{$term}%")
                    ->orWhere('reporter_name', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%")
                    ->orWhere('incident_type', 'like', "%{$term}%"))
                ->limit(3)->get()->map(fn (IncidentReport $incident) => [
                    'type' => 'Incident',
                    'title' => $incident->incident_no,
                    'subtitle' => "{$incident->incident_type} · {$incident->location}",
                    'url' => route('incidents', ['search' => $incident->incident_no]),
                ]));
        }

        if ($user->can('complaints.view')) {
            $results->push(...Complaint::query()
                ->where(fn ($query) => $query
                    ->where('complaint_no', 'like', "%{$term}%")
                    ->orWhere('complainant_name', 'like', "%{$term}%")
                    ->orWhere('respondent_name', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%"))
                ->limit(3)->get()->map(fn (Complaint $complaint) => [
                    'type' => 'Complaint',
                    'title' => $complaint->complaint_no,
                    'subtitle' => "{$complaint->complainant_name} vs. {$complaint->respondent_name}",
                    'url' => route('complaints', ['search' => $complaint->complaint_no]),
                ]));
        }

        if ($user->can('certificates.view')) {
            $results->push(...Certificate::with('resident')
                ->where('document_category', 'Certificate')
                ->where(fn ($query) => $query
                    ->where('control_no', 'like', "%{$term}%")
                    ->orWhere('type', 'like', "%{$term}%")
                    ->orWhereHas('resident', fn ($resident) => $resident
                        ->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")))
                ->limit(3)->get()->map(fn (Certificate $certificate) => [
                    'type' => 'Certificate',
                    'title' => $certificate->control_no,
                    'subtitle' => "{$certificate->type} · {$certificate->resident->full_name}",
                    'url' => route('certificates', ['search' => $certificate->control_no]),
                ]));
        }

        if ($user->can('clearances.view')) {
            $results->push(...Certificate::with('resident')
                ->where('document_category', 'Clearance')
                ->where(fn ($query) => $query
                    ->where('control_no', 'like', "%{$term}%")
                    ->orWhere('type', 'like', "%{$term}%")
                    ->orWhereHas('resident', fn ($resident) => $resident
                        ->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")))
                ->limit(3)->get()->map(fn (Certificate $clearance) => [
                    'type' => 'Clearance',
                    'title' => $clearance->control_no,
                    'subtitle' => "{$clearance->type} · {$clearance->resident->full_name}",
                    'url' => route('clearances', ['search' => $clearance->control_no]),
                ]));
        }

        if ($user->can('treasury.view')) {
            $results->push(...FeeCollection::query()
                ->where(fn ($query) => $query
                    ->where('receipt_no', 'like', "%{$term}%")
                    ->orWhere('payer_name', 'like', "%{$term}%")
                    ->orWhere('fee_type', 'like', "%{$term}%"))
                ->limit(4)->get()->map(fn (FeeCollection $collection) => [
                    'type' => 'Treasury',
                    'title' => $collection->receipt_no,
                    'subtitle' => "{$collection->payer_name} · ₱".number_format($collection->amount, 2),
                    'url' => route('treasury', ['search' => $collection->receipt_no]),
                ]));
        }

        if ($user->can('permits.view')) {
            $results->push(...BusinessPermit::query()
                ->where(fn ($query) => $query
                    ->where('permit_no', 'like', "%{$term}%")
                    ->orWhere('business_name', 'like', "%{$term}%")
                    ->orWhere('owner_name', 'like', "%{$term}%"))
                ->limit(3)->get()->map(fn (BusinessPermit $permit) => [
                    'type' => 'Business Permit',
                    'title' => $permit->permit_no,
                    'subtitle' => "{$permit->business_name} · {$permit->owner_name}",
                    'url' => route('business-permits', ['search' => $permit->permit_no]),
                ]));
        }

        return $results->take(8)->values();
    }

    public function clear(): void
    {
        $this->query = '';
        unset($this->results);
    }

    public function render()
    {
        return view('livewire.global-search');
    }
}
