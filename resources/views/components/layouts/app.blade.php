<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Barangay Management System' }} · BMS</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<div class="app-shell" x-data="{ menu: false, collapsed: window.localStorage.getItem('bms-sidebar-collapsed') === 'true', toggleSidebar() { this.collapsed = !this.collapsed; window.localStorage.setItem('bms-sidebar-collapsed', this.collapsed) } }">
    <aside class="sidebar" :class="{ open: menu, collapsed: collapsed }" x-effect="$el.querySelectorAll('nav a').forEach(link => link.title = collapsed ? link.dataset.label : '')">
        <div class="brand"><div class="brand-mark"><x-heroicon-o-building-library aria-hidden="true" /></div><div class="brand-copy"><strong>Barangay BMS</strong><span>Management System</span></div></div>
        <button type="button" class="sidebar-collapse-button" @click="toggleSidebar" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
            <x-heroicon-o-chevron-left class="collapse-left" aria-hidden="true" />
            <x-heroicon-o-chevron-right class="collapse-right" aria-hidden="true" />
        </button>
        <nav>
            <span class="nav-section-label">Workspace</span>
            <a href="{{ route('dashboard') }}" data-label="Dashboard" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-heroicon-o-squares-2x2 class="menu-icon" aria-hidden="true" /><span>Dashboard</span></a>
            @if(auth()->user()->canAny(['residents.view','households.view','officials.view']))<span class="nav-section-label">Community Records</span>@endif
            @can('residents.view')
            <a href="{{ route('residents') }}" data-label="Residents" class="{{ request()->routeIs('residents') ? 'active' : '' }}"><x-heroicon-o-users class="menu-icon" aria-hidden="true" /><span>Residents</span></a>
            @endcan
            @can('households.view')
            <a href="{{ route('households') }}" data-label="Households" class="{{ request()->routeIs('households') ? 'active' : '' }}"><x-heroicon-o-home-modern class="menu-icon" aria-hidden="true" /><span>Households</span></a>
            @endcan
            @can('officials.view')
            <a href="{{ route('officials') }}" data-label="Officials" class="{{ request()->routeIs('officials') ? 'active' : '' }}"><x-heroicon-o-identification class="menu-icon" aria-hidden="true" /><span>Officials</span></a>
            @endcan
            @if(auth()->user()->canAny(['blotters.view','incidents.view','complaints.view','clearances.view','certificates.view','permits.view','treasury.view']))<span class="nav-section-label">Services & Operations</span>@endif
            @can('blotters.view')
            <a href="{{ route('blotters') }}" data-label="Blotter" class="{{ request()->routeIs('blotters') ? 'active' : '' }}"><x-heroicon-o-scale class="menu-icon" aria-hidden="true" /><span>Blotter</span></a>
            @endcan
            @can('incidents.view')
            <a href="{{ route('incidents') }}" data-label="Incident Reports" class="{{ request()->routeIs('incidents') ? 'active' : '' }}"><x-heroicon-o-exclamation-triangle class="menu-icon" aria-hidden="true" /><span>Incident Reports</span></a>
            @endcan
            @can('complaints.view')
            <a href="{{ route('complaints') }}" data-label="Complaints" class="{{ request()->routeIs('complaints') ? 'active' : '' }}"><x-heroicon-o-chat-bubble-left-right class="menu-icon" aria-hidden="true" /><span>Complaints</span></a>
            @endcan
            @can('clearances.view')
            <a href="{{ route('clearances') }}" data-label="Clearances" class="{{ request()->routeIs('clearances') ? 'active' : '' }}"><x-heroicon-o-shield-check class="menu-icon" aria-hidden="true" /><span>Clearances</span></a>
            @endcan
            @can('certificates.view')
            <a href="{{ route('certificates') }}" data-label="Certificates" class="{{ request()->routeIs('certificates') ? 'active' : '' }}"><x-heroicon-o-document-check class="menu-icon" aria-hidden="true" /><span>Certificates</span></a>
            @endcan
            @can('permits.view')
            <a href="{{ route('business-permits') }}" data-label="Business Permits" class="{{ request()->routeIs('business-permits*') ? 'active' : '' }}"><x-heroicon-o-briefcase class="menu-icon" aria-hidden="true" /><span>Business Permits</span></a>
            @endcan
            @can('treasury.view')<a href="{{ route('treasury') }}" data-label="Treasury" class="{{ request()->routeIs('treasury') ? 'active' : '' }}"><x-heroicon-o-banknotes class="menu-icon" aria-hidden="true" /><span>Treasury</span></a>@endcan
            @if(auth()->user()->canAny(['health.view','analytics.view','ai.view','forecast.view','audit.view']))<span class="nav-section-label">Insights & Oversight</span>@endif
            @can('health.view')<a href="{{ route('health') }}" data-label="Health & Nutrition" class="{{ request()->routeIs('health') ? 'active' : '' }}"><x-heroicon-o-heart class="menu-icon" aria-hidden="true" /><span>Health & Nutrition</span></a>@endcan
            @can('analytics.view')<a href="{{ route('analytics') }}" data-label="Data Analytics" class="{{ request()->routeIs('analytics*') ? 'active' : '' }}"><x-heroicon-o-chart-bar-square class="menu-icon" aria-hidden="true" /><span>Data Analytics</span></a>@endcan
            @can('ai.view')<a href="{{ route('ai-insights') }}" data-label="AI Insights" class="{{ request()->routeIs('ai-insights') ? 'active' : '' }}"><x-heroicon-o-sparkles class="menu-icon" aria-hidden="true" /><span>AI Insights</span></a>@endcan
            @can('forecast.view')<a href="{{ route('forecasting') }}" data-label="Forecasting" class="{{ request()->routeIs('forecasting') ? 'active' : '' }}"><x-heroicon-o-presentation-chart-line class="menu-icon" aria-hidden="true" /><span>Forecasting</span></a>@endcan
            @can('audit.view')<a href="{{ route('audit') }}" data-label="Audit Trail" class="{{ request()->routeIs('audit') ? 'active' : '' }}"><x-heroicon-o-clipboard-document-list class="menu-icon" aria-hidden="true" /><span>Audit Trail</span></a>@endcan
            @if(auth()->user()->canAny(['roles.manage','libraries.manage']) || auth()->user()->hasRole('Admin'))<span class="nav-section-label">Administration</span>@endif
            @can('roles.manage')<a href="{{ route('access-control') }}" data-label="Access Control" class="{{ request()->routeIs('access-control') ? 'active' : '' }}"><x-heroicon-o-lock-closed class="menu-icon" aria-hidden="true" /><span>Access Control</span></a>@endcan
            @can('libraries.manage')<a href="{{ route('dropdown-libraries') }}" data-label="Dropdown Libraries" class="{{ request()->routeIs('dropdown-libraries') ? 'active' : '' }}"><x-heroicon-o-list-bullet class="menu-icon" aria-hidden="true" /><span>Dropdown Libraries</span></a>@endcan
            @role('Admin')<a href="{{ route('ai-settings') }}" data-label="AI Settings" class="{{ request()->routeIs('ai-settings') ? 'active' : '' }}"><x-heroicon-o-cog-6-tooth class="menu-icon" aria-hidden="true" /><span>AI Settings</span></a>@endrole
        </nav>
        <div class="sidebar-security"><x-heroicon-o-shield-check aria-hidden="true" /><div><strong>Secure workspace</strong><span>RA 10173 compliant</span></div></div>
    </aside>
    <div class="main-shell" :class="{ collapsed: collapsed }">
        <header class="topbar">
            <button class="menu-button" @click="menu=!menu" aria-label="Toggle navigation menu">
                <x-heroicon-o-bars-3 class="topbar-icon" />
            </button>

            <livewire:global-search />

            <div class="top-actions">
                <div class="user-menu" x-data="{ profileOpen: false }" @click.outside="profileOpen = false">
                    <button type="button"
                            class="user-menu-trigger"
                            @click="profileOpen = !profileOpen"
                            :aria-expanded="profileOpen"
                            aria-haspopup="menu">
                        <span class="avatar">{{ collect(explode(' ', auth()->user()->name))->map(fn($name) => strtoupper(substr($name, 0, 1)))->take(2)->join('') }}</span>
                        <span class="profile">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->getRoleNames()->first() }}</small>
                        </span>
                        <x-heroicon-o-chevron-down class="user-chevron" aria-hidden="true" />
                    </button>

                    <div class="profile-menu" x-show="profileOpen" x-transition.origin.top.right x-cloak role="menu">
                        <div class="profile-menu-header">
                            <span class="avatar profile-avatar">{{ collect(explode(' ', auth()->user()->name))->map(fn($name) => strtoupper(substr($name, 0, 1)))->take(2)->join('') }}</span>
                            <div>
                                <strong>{{ auth()->user()->name }}</strong>
                                <span>{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                        <div class="profile-menu-details">
                            <div><span>Assigned role</span><strong>{{ auth()->user()->getRoleNames()->first() }}</strong></div>
                            <div><span>Account status</span><strong class="account-active"><i></i> Active</strong></div>
                        </div>
                        <a href="{{ route('profile') }}" class="profile-menu-link" role="menuitem">
                            <x-heroicon-o-user-circle class="profile-menu-icon" />
                            <span>My Profile</span>
                            <x-heroicon-o-chevron-right class="profile-menu-arrow" />
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="profile-logout" role="menuitem">
                                <x-heroicon-o-arrow-right-on-rectangle class="profile-menu-icon" />
                                <span>Sign out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main>{{ $slot }}</main>
        <footer>© {{ date('Y') }} Barangay Management System. All rights reserved. <span>Data Privacy Policy · Terms of Service · Help Center</span></footer>
    </div>
</div>
</body>
</html>
