<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function authenticate(): void
    {
        $credentials = $this->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials, $this->remember)) {
            $this->addError('email', 'The provided credentials are incorrect.');
            return;
        }

        session()->regenerate();
        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render() { return view('livewire.login')->layout('components.layouts.guest'); }
}
