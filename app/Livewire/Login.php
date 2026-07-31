<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function authenticate(): void
    {
        $credentials = $this->validate(['email' => 'required|email', 'password' => 'required|string']);
        $throttleKey = Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Too many sign-in attempts. Try again in {$seconds} seconds.");
            return;
        }

        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'The provided credentials are incorrect.');
            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();
        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render() { return view('livewire.login')->layout('components.layouts.guest'); }
}
