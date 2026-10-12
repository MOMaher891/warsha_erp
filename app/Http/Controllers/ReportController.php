<?php

namespace App\Http\Controllers;

use App\Services\ReportEngine;
use App\Exports\GeneralReportExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    protected ReportEngine $reportEngine;

    public function __construct(ReportEngine $reportEngine)
    {
        $this->reportEngine = $reportEngine;
    }

    /**
     * Report Center: Display all categories and report cards.
     */
    public function index()
    {
        $categories = ReportEngine::getAvailableReports();
        return view('reports.index', compact('categories'));
    }

    /**
     * Show a specific report with filters, results table, and totals.
     */
    public function show(string $key, Request $request)
    {
        $filters = $request->only(['from_date', 'to_date', 'customer_id', 'status', 'box_id']);
        if (empty($filters['from_date'])) {
            $filters['from_date'] = now()->startOfMonth()->toDateString();
        }
        if (empty($filters['to_date'])) {
            $filters['to_date'] = now()->toDateString();
        }

        $report = $this->reportEngine->generate($key, $filters);
        $categories = ReportEngine::getAvailableReports();

        return view('reports.show', compact('report', 'key', 'filters', 'categories'));
    }

    /**
     * Export report to PDF via mPDF.
     */
    public function exportPdf(string $key, Request $request)
    {
        $filters = $request->only(['from_date', 'to_date', 'customer_id', 'status', 'box_id']);
        return $this->reportEngine->exportPdf($key, $filters);
    }

    /**
     * Export report to Excel via Maatwebsite/Excel.
     */
    public function exportExcel(string $key, Request $request)
    {
        $filters = $request->only(['from_date', 'to_date', 'customer_id', 'status', 'box_id']);
        $reportData = $this->reportEngine->generate($key, $filters);

        $filename = "report-{$key}-" . date('Ymd-His') . ".xlsx";
        return Excel::download(new GeneralReportExport($reportData), $filename);
    }

    /**
     * Printable view of report.
     */
    public function print(string $key, Request $request)
    {
        $filters = $request->only(['from_date', 'to_date', 'customer_id', 'status', 'box_id']);
        $report = $this->reportEngine->generate($key, $filters);

        return view('reports.pdf_template', compact('report'));
    }
}
