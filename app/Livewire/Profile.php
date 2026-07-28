<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Profile extends Component
{
    public array $profile = [];
    public array $passwordForm = [];

    public function mount(): void
    {
        $user = auth()->user();
        $this->profile = $user->only(['name', 'email', 'employee_no', 'job_title', 'contact_number', 'address']);
        $this->resetPasswordForm();
    }

    public function saveProfile(): void
    {
        $user = auth()->user();
        $data = $this->validate([
            'profile.name' => ['required', 'string', 'max:150'],
            'profile.email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'profile.employee_no' => ['nullable', 'string', 'max:50'],
            'profile.job_title' => ['nullable', 'string', 'max:100'],
            'profile.contact_number' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'profile.address' => ['nullable', 'string', 'max:500'],
        ], [
            'profile.contact_number.regex' => 'Enter a valid Philippine mobile number.',
        ])['profile'];

        foreach (['employee_no', 'job_title', 'contact_number', 'address'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        $user->update($data);
        activity('account')->causedBy($user)->performedOn($user)->log('Account profile updated');
        session()->flash('profile_success', 'Profile information updated.');
    }

    public function changePassword(): void
    {
        $data = $this->validate([
            'passwordForm.current_password' => ['required', 'current_password'],
            'passwordForm.password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'passwordForm.current_password.current_password' => 'The current password is incorrect.',
        ])['passwordForm'];

        $user = auth()->user();
        $user->update(['password' => Hash::make($data['password'])]);
        activity('account')->causedBy($user)->performedOn($user)->log('Account password changed');
        $this->resetPasswordForm();
        session()->flash('password_success', 'Password changed successfully.');
    }

    private function resetPasswordForm(): void
    {
        $this->passwordForm = ['current_password' => '', 'password' => '', 'password_confirmation' => ''];
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.profile', [
            'role' => auth()->user()->getRoleNames()->first() ?? 'Unassigned',
            'permissionCount' => auth()->user()->getAllPermissions()->count(),
        ])->layout('components.layouts.app', ['title' => 'My Profile']);
    }
}
