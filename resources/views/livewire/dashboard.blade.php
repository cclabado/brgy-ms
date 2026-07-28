<div class="page role-dashboard role-{{ strtolower($role) }}">
    <section class="dashboard-hero">
        <div>
            <span class="dashboard-eyebrow">{{ $dashboardMeta['eyebrow'] }}</span>
            <h1>{{ $dashboardMeta['title'] }}</h1>
            <p>{{ $dashboardMeta['description'] }}</p>
            <div class="dashboard-welcome"><x-heroicon-o-user-circle /> Welcome back, <strong>{{ auth()->user()->name }}</strong></div>
        </div>
        <div class="dashboard-hero-meta">
            <span class="dashboard-role-chip"><i></i>{{ $role }}</span>
            <strong>{{ now()->format('l') }}</strong>
            <span>{{ now()->format('F j, Y') }}</span>
        </div>
    </section>

    @includeIf('livewire.dashboard.'.strtolower($role))
</div>
