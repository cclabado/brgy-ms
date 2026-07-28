<?php

namespace App\Livewire;

use App\Support\LookupLibrary;

class Certificates extends DocumentRequests
{
    protected function category(): string { return 'Certificate'; }
    protected function permissionPrefix(): string { return 'certificates'; }
    protected function documentTypes(): array
    {
        return LookupLibrary::values('document.certificate_type');
    }
}
