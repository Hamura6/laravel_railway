<?php

namespace App\Exports;

use App\Models\Affiliate;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StatusAffiliatesExport implements FromCollection, WithHeadings, WithEvents, WithCustomStartCell, WithTitle
{
    protected $statusTotal;
    protected $total;
    protected $estadosText;
    protected $affiliates;

    public function __construct(array $statusTotal)
    {
        $this->statusTotal = $statusTotal;

        $estados = array_keys($this->statusTotal);

        $this->affiliates = Affiliate::select('id', 'user_id', 'status', 'created_at')
            ->addSelect([
                'ultimoPago' => Payment::selectRaw("
                    CASE
                        WHEN status = 'Por pagar'
                            THEN DATE_SUB(`date`, INTERVAL 1 MONTH)
                        ELSE `date`
                    END
                ")
                    ->whereColumn('affiliate_id', 'affiliates.id')
                    ->where('fee_id', 1)
                    ->orderByRaw("
                        CASE
                            WHEN status = 'Por pagar' THEN 1
                            ELSE 2
                        END ASC
                    ")
                    ->orderByRaw("
                        CASE
                            WHEN status = 'Por pagar' THEN `date`
                            ELSE NULL
                        END ASC
                    ")
                    ->orderByRaw("
                        CASE
                            WHEN status != 'Por pagar' THEN `date`
                            ELSE NULL
                        END DESC
                    ")
                    ->limit(1)
            ])
            ->with(['user:id,name,last_name'])
            ->whereIn('status', $estados)
            ->get();

        $this->total = $this->affiliates->count();

        $estadoText = '';
        foreach ($this->statusTotal as $estado => $count) {
            $estadoText .= "$estado = $count, ";
        }
        $this->estadosText = rtrim($estadoText, ', ');
    }

    public function collection()
    {
        $data = $this->affiliates->map(function ($affiliate, $index) {
            return [
                '#' => $index + 1,
                'Matrícula' => $affiliate->id,
                'Afiliado' => $affiliate->user->name . ' ' . $affiliate->user->last_name,
                'Estado' => ucfirst($affiliate->status),
                'Antigüedad (años)' => $affiliate->antique,
                'Último pago aporte' => Carbon::parse($affiliate->ultimoPago)->locale('es')->isoFormat('MMMM YYYY'),
            ];
        });

        return new Collection($data);
    }

    public function headings(): array
    {
        return [
            ['#', 'Matrícula', 'Afiliado', 'Estado', 'Antigüedad (años)', 'Último pago aporte'],
        ];
    }

    public function title(): string
    {
        return 'Afiliados por estado';
    }

    public function startCell(): string
    {
        return 'A7';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

         
                $sheet->mergeCells('A1:F1');
                $sheet->setCellValue('A1', 'REPORTE DE AFILIADOS POR ESTADO');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->mergeCells('A2:C2');
                $sheet->mergeCells('D2:F2');
                $sheet->setCellValue('A2', 'INSTITUCIÓN: Ilustre Colegio de Abogados');
                $sheet->setCellValue('D2', 'GESTIÓN: ' . now()->year);

                $sheet->mergeCells('A3:F3');
                $sheet->setCellValue('A3', 'ESTADOS: ' . $this->estadosText);

                $sheet->mergeCells('A4:F4');
                $sheet->setCellValue('A4', 'TOTAL DE AFILIADOS: ' . $this->total);

                $sheet->setCellValue('A6', '');

                $headerRow = 7;
                $lastRow = $sheet->getHighestRow();
                $lastColumn = $sheet->getHighestColumn();

                $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E6E6E6'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                $sheet->getStyle("A{$headerRow}:{$lastColumn}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                for ($i = $headerRow + 1; $i <= $lastRow; $i++) {
                    if ($i % 2 === 0) {
                        $sheet->getStyle("A{$i}:{$lastColumn}{$i}")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'F9F9F9'],
                            ],
                        ]);
                    }
                }

                foreach (range('A', $lastColumn) as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
