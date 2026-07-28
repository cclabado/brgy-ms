<div class="page account-profile-page">
    <div class="page-heading account-page-heading">
        <div>
            <p>Account Settings</p>
            <h1>My Profile</h1>
            <span>Manage your staff identity, contact details, and account security.</span>
        </div>
        <div class="privacy-badge"><x-heroicon-o-shield-check class="button-icon" /> Protected account</div>
    </div>

    <div class="account-profile-layout">
        <aside class="panel account-identity-card">
            <div class="account-cover"><span></span><i></i></div>
            <div class="account-identity-body">
                <span class="account-profile-avatar">{{ collect(explode(' ', auth()->user()->name))->map(fn($name) => strtoupper(substr($name, 0, 1)))->take(2)->join('') }}</span>
                <h2>{{ auth()->user()->name }}</h2>
                <p>{{ auth()->user()->email }}</p>
                <span class="account-role-badge"><x-heroicon-o-shield-check /> {{ $role }}</span>

                <div class="account-facts">
                    <div><span><x-heroicon-o-identification /> Employee number</span><strong>{{ auth()->user()->employee_no ?: 'Not provided' }}</strong></div>
                    <div><span><x-heroicon-o-briefcase /> Job title</span><strong>{{ auth()->user()->job_title ?: 'Not provided' }}</strong></div>
                    <div><span><x-heroicon-o-key /> Access</span><strong>{{ $permissionCount }} permissions</strong></div>
                    <div><span><x-heroicon-o-check-circle /> Account status</span><strong class="profile-status-active"><i></i> Active</strong></div>
                </div>

                <div class="account-privacy-note">
                    <x-heroicon-o-lock-closed />
                    <div><strong>Private information</strong><span>Your mobile number and address are encrypted in the database.</span></div>
                </div>
            </div>
        </aside>

        <div class="account-settings-stack">
            <section class="panel account-settings-card">
                <div class="account-card-heading">
                    <span class="account-card-icon"><x-heroicon-o-user /></span>
                    <div><h2>Personal Information</h2><span>Details shown on your barangay staff account</span></div>
                </div>
                @if(session('profile_success'))<div class="alert account-alert">✓ {{ session('profile_success') }}</div>@endif
                <form wire:submit="saveProfile" class="form-grid account-form">
                    <label><span>Full name</span><input wire:model="profile.name" autocomplete="name" placeholder="Enter your full name">@error('profile.name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Email address</span><input type="email" wire:model="profile.email" autocomplete="email" placeholder="name@barangay.local">@error('profile.email')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Employee number</span><input wire:model="profile.employee_no" placeholder="e.g. EMP-001">@error('profile.employee_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Job title</span><input wire:model="profile.job_title" placeholder="e.g. Barangay Secretary">@error('profile.job_title')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Mobile number</span><input type="tel" wire:model="profile.contact_number" placeholder="09171234567" autocomplete="tel">@error('profile.contact_number')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Home or office address</span><textarea wire:model="profile.address" rows="3" autocomplete="street-address" placeholder="Enter your complete address"></textarea>@error('profile.address')<em>{{ $message }}</em>@enderror</label>
                    <div class="wide account-form-footer"><span><x-heroicon-o-lock-closed /> Sensitive information is stored securely.</span><button class="primary-button"><x-heroicon-o-check class="button-icon" /> Save Changes</button></div>
                </form>
            </section>

            <section class="panel account-settings-card">
                <div class="account-card-heading">
                    <span class="account-card-icon security"><x-heroicon-o-key /></span>
                    <div><h2>Password & Security</h2><span>Protect your account with a strong, unique password</span></div>
                </div>
                @if(session('password_success'))<div class="alert account-alert">✓ {{ session('password_success') }}</div>@endif
                <form wire:submit="changePassword" class="form-grid account-form password-form">
                    <label class="wide"><span>Current password</span><input type="password" wire:model="passwordForm.current_password" autocomplete="current-password" placeholder="Enter your current password">@error('passwordForm.current_password')<em>{{ $message }}</em>@enderror</label>
                    <label><span>New password</span><input type="password" wire:model="passwordForm.password" autocomplete="new-password" placeholder="Create a new password">@error('passwordForm.password')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Confirm new password</span><input type="password" wire:model="passwordForm.password_confirmation" autocomplete="new-password" placeholder="Repeat the new password"></label>
                    <div class="wide password-guidance"><x-heroicon-o-information-circle /><span>Use at least 8 characters with uppercase, lowercase, number, and symbol.</span></div>
                    <div class="wide account-form-footer"><span>Password changes are recorded in the audit trail.</span><button class="secondary-button"><x-heroicon-o-lock-closed class="button-icon" /> Update Password</button></div>
                </form>
            </section>
        </div>
    </div>
</div>
