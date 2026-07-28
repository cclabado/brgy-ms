<?php

namespace App\Http\Controllers;

use App\Models\BusinessPermit;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BusinessPermitDocumentController extends Controller
{
    public function pdf(BusinessPermit $permit)
    {
        abort_unless($permit->status === 'Released', 422, 'Only released permits can be printed.');
        $permit->load(['approver', 'feeCollection']);
        $verificationUrl = route('business-permits.verify', $permit->verification_token);
        $qrCode = base64_encode(QrCode::format('svg')->size(180)->margin(1)->generate($verificationUrl));
        return Pdf::loadView('pdf.business-permit', compact('permit', 'verificationUrl', 'qrCode'))
            ->setPaper('a4', 'portrait')->download($permit->permit_no.'.pdf');
    }

    public function verify(BusinessPermit $permit)
    {
        $permit->updateQuietly(['verified_at' => now()]);
        return view('business-permits.verify', compact('permit'));
    }
}
