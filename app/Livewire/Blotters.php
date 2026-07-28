<?php

namespace App\Livewire;

use App\Models\Blotter;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Blotters extends Component
{
    use WithPagination;
    #[Url] public string $search = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function create(): void { abort_unless(auth()->user()->can('blotters.manage'),403); $this->editingId = null; $this->form = ['case_no' => 'BLT-'.date('Y').'-'.str_pad((string)(Blotter::count()+1), 4, '0', STR_PAD_LEFT), 'incident_date' => today()->format('Y-m-d'), 'incident_type' => LookupLibrary::default('blotter.incident_type'), 'priority' => LookupLibrary::default('blotter.priority'), 'status' => LookupLibrary::default('blotter.status')]; $this->showForm = true; }
    public function edit(int $id): void { abort_unless(auth()->user()->can('blotters.manage'),403); $b = Blotter::findOrFail($id); $this->editingId = $id; $this->form = $b->only(['case_no','complainant','respondent','incident_type','location','details','priority','status']); $this->form['incident_date']=$b->incident_date->format('Y-m-d'); $this->form['hearing_date']=$b->hearing_date?->format('Y-m-d'); $this->showForm=true; }
    public function save(): void { abort_unless(auth()->user()->can('blotters.manage'),403); $data=$this->validate(['form.case_no'=>'required|max:30|unique:blotters,case_no,'.($this->editingId??'NULL'),'form.incident_date'=>'required|date','form.complainant'=>'required|max:150','form.respondent'=>'required|max:150','form.incident_type'=>['required',Rule::in(LookupLibrary::values('blotter.incident_type'))],'form.location'=>'required|max:200','form.details'=>'required','form.priority'=>['required',Rule::in(LookupLibrary::values('blotter.priority'))],'form.status'=>['required',Rule::in(LookupLibrary::values('blotter.status'))],'form.hearing_date'=>'nullable|date'])['form']; Blotter::updateOrCreate(['id'=>$this->editingId],$data); $this->showForm=false; session()->flash('success','Blotter record saved.'); }
    public function delete(int $id): void { abort_unless(auth()->user()->can('blotters.manage'),403); Blotter::findOrFail($id)->delete(); session()->flash('success','Blotter record deleted.'); }
    public function render() { abort_unless(auth()->user()->can('blotters.view'),403); $blotters=Blotter::query()->when($this->search,fn($q)=>$q->where(fn($q)=>$q->where('case_no','like',"%{$this->search}%")->orWhere('complainant','like',"%{$this->search}%")->orWhere('respondent','like',"%{$this->search}%")))->latest()->paginate(10); return view('livewire.blotters',['blotters'=>$blotters,'incidentTypes'=>LookupLibrary::options('blotter.incident_type'),'priorities'=>LookupLibrary::options('blotter.priority'),'blotterStatuses'=>LookupLibrary::options('blotter.status')])->layout('components.layouts.app',['title'=>'Blotter Records']); }
}
