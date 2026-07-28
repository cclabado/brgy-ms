<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CertificateDocumentController extends Controller
{
    public function pdf(Certificate $certificate)
    {
        abort_unless($certificate->status === 'Released', 422, 'Only released certificates can be printed.');
        $certificate->load(['resident','issuer']);
        $verificationUrl = route('certificates.verify', $certificate->verification_token);
        $qrCode = base64_encode(QrCode::format('svg')->size(180)->margin(1)->generate($verificationUrl));

        return Pdf::loadView('pdf.certificate', compact('certificate','verificationUrl','qrCode'))
            ->setPaper('a4', 'landscape')
            ->download($certificate->control_no.'.pdf');
    }

    public function verify(Certificate $certificate)
    {
        $certificate->load('resident');
        $certificate->updateQuietly(['verified_at'=>now()]);
        return view('certificates.verify', compact('certificate'));
    }
}
