<?php

namespace App\Http\Controllers;

use App\Services\ActivityReport;
use App\Services\ActivityReportPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function dashboard(Request $request, ActivityReport $report): View
    {
        if (! $request->user()->can('statistics.view')) {
            return view('dashboard');
        }

        $data = $this->data($request, $report);

        return view('reports.dashboard', $data + $report->dashboardDetails($data['filters']));
    }

    public function pdf(Request $request, ActivityReport $report, ActivityReportPdf $pdf): Response
    {
        $data = $this->data($request, $report);
        $suffix = implode('_', $data['filters']) ?: 'complet';
        $disposition = $request->routeIs('reports.download') ? 'attachment' : 'inline';

        return response($pdf->render($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="rapport-drjs-'.$suffix.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function data(Request $request, ActivityReport $report): array
    {
        $dates = $request->validate([
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'required_with' => 'Renseignez les deux dates pour filtrer la période.',
            'date_format' => 'Saisissez une date valide.',
            'to.after_or_equal' => 'La fin doit être égale ou postérieure au début.',
        ]);

        return $report->build($dates['from'] ?? null, $dates['to'] ?? null);
    }
}
