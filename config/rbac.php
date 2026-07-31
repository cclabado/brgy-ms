<?php

return [
    'modules' => [
        'dashboard' => ['label' => 'Dashboard', 'description' => 'Role-specific operational overview', 'permissions' => ['dashboard.view']],
        'residents' => ['label' => 'Residents', 'description' => 'Resident registry and protected personal data', 'permissions' => ['residents.view', 'residents.manage']],
        'households' => ['label' => 'Households', 'description' => 'Household heads and family membership', 'permissions' => ['households.view', 'households.manage']],
        'officials' => ['label' => 'Barangay Officials', 'description' => 'Official roster, committees, and term records', 'permissions' => ['officials.view', 'officials.manage']],
        'blotters' => ['label' => 'Blotter', 'description' => 'Formal barangay blotter cases', 'permissions' => ['blotters.view', 'blotters.manage']],
        'incidents' => ['label' => 'Incident Reports', 'description' => 'Public safety and response records', 'permissions' => ['incidents.view', 'incidents.manage']],
        'complaints' => ['label' => 'Complaints', 'description' => 'Complaint intake, mediation, and endorsement', 'permissions' => ['complaints.view', 'complaints.manage']],
        'clearances' => ['label' => 'Clearances', 'description' => 'Barangay and business clearance processing', 'permissions' => ['clearances.view', 'clearances.manage', 'clearances.issue']],
        'certificates' => ['label' => 'Certificates', 'description' => 'Resident certificate processing and issuance', 'permissions' => ['certificates.view', 'certificates.manage', 'certificates.issue']],
        'permits' => ['label' => 'Business Permits', 'description' => 'Applications, inspection, approval, and release', 'permissions' => ['permits.view', 'permits.manage', 'permits.issue']],
        'treasury' => ['label' => 'Treasury', 'description' => 'Fee collection and official receipt ledger', 'permissions' => ['treasury.view', 'treasury.manage']],
        'health' => ['label' => 'Health & Nutrition', 'description' => 'Encrypted health profiles and nutrition tracking', 'permissions' => ['health.view', 'health.manage']],
        'audit' => ['label' => 'Audit Trail', 'description' => 'Administrative modification history', 'permissions' => ['audit.view']],
        'analytics' => ['label' => 'Data Analytics', 'description' => 'Aggregated barangay indicators, data quality, and reports', 'permissions' => ['analytics.view', 'analytics.export', 'analytics.manage', 'analytics.residents', 'analytics.cases', 'analytics.services', 'analytics.treasury', 'analytics.health']],
        'ai' => ['label' => 'AI Insights', 'description' => 'Privacy-safe explanations of role-scoped aggregate indicators', 'permissions' => ['ai.view', 'ai.manage']],
        'forecast' => ['label' => 'Forecasting', 'description' => 'Aggregate historical trends and indicative planning projections', 'permissions' => ['forecast.view', 'forecast.manage']],
        'access' => ['label' => 'Access Control', 'description' => 'Staff role assignment and access policy', 'permissions' => ['roles.manage']],
        'libraries' => ['label' => 'Dropdown Libraries', 'description' => 'Administrator-managed choices used across forms', 'permissions' => ['libraries.manage']],
    ],

    'roles' => [
        'Admin' => [
            'description' => 'System administrator with unrestricted access to every module and security function.',
            'permissions' => '*',
        ],
        'Captain' => [
            'description' => 'Full operational and administrative access, including staff role assignment.',
            'permissions' => '*-libraries.manage',
        ],
        'Secretary' => [
            'description' => 'Full operational database access without authority to change staff roles.',
            'permissions' => '*-roles.manage,libraries.manage,analytics.manage,analytics.treasury,analytics.health',
        ],
        'Treasurer' => [
            'description' => 'Strictly confined to the dashboard and treasury collection ledger.',
            'permissions' => ['dashboard.view', 'treasury.view', 'treasury.manage', 'analytics.view', 'analytics.export', 'analytics.treasury', 'ai.view', 'forecast.view'],
        ],
        'BHW' => [
            'description' => 'Strictly confined to the dashboard, health profiles, and nutrition records.',
            'permissions' => ['dashboard.view', 'health.view', 'health.manage', 'analytics.view', 'analytics.health', 'ai.view', 'forecast.view'],
        ],
    ],
];
