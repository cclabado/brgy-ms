<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsReportController extends Controller
{
    public function csv(Request $request, AnalyticsService $analytics): StreamedResponse
    {
        abort_unless($request->user()->can('analytics.export'), 403);
        $report = $this->report($request, $analytics);
        activity('analytics')->causedBy($request->user())->withProperties(['format' => 'csv', 'scope' => $report['scope']])->log('Analytics report exported');

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Barangay Management System — Aggregated Analytics Report']);
            fputcsv($handle, ['Period', $report['scope']['from']->format('M d, Y').' to '.$report['scope']['to']->format('M d, Y')]);
            fputcsv($handle, ['Purok', $report['scope']['purok'] ?: 'All puroks']);
            fputcsv($handle, []);
            fputcsv($handle, ['Section', 'Metric', 'Value']);
            foreach ($report['sections'] as $section => $metrics) {
                foreach ($metrics as $metric => $value) {
                    fputcsv($handle, [str($section)->headline(), str($metric)->headline(), is_iterable($value) ? collect($value)->map(fn ($item, $label) => "{$label}: {$item}")->join(' | ') : $value]);
                }
            }
            fclose($handle);
        }, 'barangay-analytics-'.$report['scope']['from']->format('Ymd').'-'.$report['scope']['to']->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function pdf(Request $request, AnalyticsService $analytics)
    {
        abort_unless($request->user()->can('analytics.export'), 403);
        $report = $this->report($request, $analytics);
        activity('analytics')->causedBy($request->user())->withProperties(['format' => 'pdf', 'scope' => $report['scope']])->log('Analytics report exported');

        return Pdf::loadView('pdf.analytics-report', $report)->setPaper('a4', 'portrait')
            ->download('barangay-analytics-'.$report['scope']['from']->format('Ymd').'-'.$report['scope']['to']->format('Ymd').'.pdf');
    }

    private function report(Request $request, AnalyticsService $analytics): array
    {
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from'], 'purok' => ['nullable', 'string', 'max:100']]);
        return $analytics->report($request->user(), Carbon::parse($data['from']), Carbon::parse($data['to']), $data['purok'] ?? null);
    }
}
