<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GeneralReportExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    protected array $reportData;

    public function __construct(array $reportData)
    {
        $this->reportData = $reportData;
    }

    public function headings(): array
    {
        return $this->reportData['columns'] ?? [];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->reportData['rows'] ?? [] as $row) {
            $rows[] = array_values($row);
        }

        // Add totals row if exists
        if (!empty($this->reportData['totals'])) {
            $totalsRow = [];
            $colsCount = count($this->headings());
            $totalsRow[0] = 'الإجمالي';
            for ($i = 1; $i < $colsCount - 1; $i++) {
                $totalsRow[$i] = '';
            }
            // Put primary total in last column
            $totalsRow[$colsCount - 1] = implode(' | ', array_map(
                fn($k, $v) => "{$k}: {$v}",
                array_keys($this->reportData['totals']),
                $this->reportData['totals']
            ));
            $rows[] = $totalsRow;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        // Set RTL direction
        $sheet->setRightToLeft(true);

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'name' => 'Cairo'],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'D97706'], // Amber theme
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }
}
