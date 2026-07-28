<?php

namespace App\Livewire;

use App\Support\LookupLibrary;

class Clearances extends DocumentRequests
{
    protected function category(): string { return 'Clearance'; }
    protected function permissionPrefix(): string { return 'clearances'; }
    protected function documentTypes(): array
    {
        return LookupLibrary::values('document.clearance_type');
    }
}
