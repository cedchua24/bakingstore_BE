<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductExcelExport implements FromCollection, WithHeadings, WithStyles, WithEvents, ShouldAutoSize, WithCustomStartCell, WithDrawings
{
    private $categoryRows = [];
    private $headingRow = 10;
    private $shop = null;

    public function collection()
    {
        $data = DB::table('category as c')
            ->join('products as p', 'c.id', '=', 'p.category_id')
            ->join('brand as b', 'b.id', '=', 'p.brand_id')
            ->select(
                'p.id',
                'c.category_name',
                'b.brand_name',
                'p.product_name',
                'p.price',
                'p.quantity',
                'p.weight',
                'p.variation',
                DB::raw("CASE WHEN ".Product::packStockSql('p')." <= 0 THEN 'OUT OF STOCK' ELSE ".Product::packStockSql('p')." END as stock"),
                DB::raw("CASE WHEN p.stock_pc <= 0 THEN 'OUT OF STOCK' ELSE p.stock_pc END as stock_pc"),
                'p.stock_warning',
                DB::raw("'' as input_stock_warning"),
                DB::raw("'' as approval")
            )
            ->where('p.disabled', 0)
            ->orderByRaw('c.ordering IS NULL, c.ordering = 0, c.ordering ASC')
            ->orderBy('c.category_name', 'asc')
            ->orderBy('b.brand_name', 'asc')
            ->orderBy('p.product_name', 'asc')
            ->get()
            ->groupBy('category_name');

        $rows = collect();
        $rowNumber = $this->headingRow + 1;

        foreach ($data as $categoryName => $items) {
            $rows->push([
                $categoryName,
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
            ]);

            $this->categoryRows[] = $rowNumber;
            $rowNumber++;

            foreach ($items as $item) {
                $unitWeight = $item->quantity > 0
                    ? $item->weight / $item->quantity
                    : $item->weight;

                $quantity = $item->quantity > 1
                    ? $item->quantity . ' x ' . $unitWeight . $item->variation
                    : $unitWeight . $item->variation;

                $rows->push([
                    $item->id,
                    $item->brand_name,
                    $item->product_name,
                    $item->price,
                    $quantity,
                    $item->stock,
                    $item->stock_pc,
                    $item->stock_warning,
                    $item->input_stock_warning,
                    $item->approval,
                ]);

                $rowNumber++;
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Brand Name',
            'Product Name',
            'Price',
            'Quantity',
            'Stock',
            'Stock (PC)',
            'Stock Warning',
            'Input Actual Stock',
            'Input Actual Stock_PC',
            'Approval',
        ];
    }

    public function startCell(): string
    {
        return "A{$this->headingRow}";
    }

    public function drawings()
    {
        $drawing = new Drawing();
        $drawing->setName('MDR Logo');
        $drawing->setDescription('MDR Logo');
        $drawing->setPath($this->logoPath());
        $drawing->setHeight(150);
        $drawing->setCoordinates('E1');
        $drawing->setOffsetX(20);
        $drawing->setOffsetY(5);

        return $drawing;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            $this->headingRow => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F2937'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $shop = $this->getActiveShop();

                $sheet->mergeCells('A1:K4');
                $sheet->mergeCells('A5:K5');
                $sheet->mergeCells('A6:K6');
                $sheet->mergeCells('A7:K7');
                $sheet->mergeCells('A8:K8');

                $sheet->getRowDimension(1)->setRowHeight(35);
                $sheet->getRowDimension(2)->setRowHeight(35);
                $sheet->getRowDimension(3)->setRowHeight(35);
                $sheet->getRowDimension(4)->setRowHeight(35);
                $sheet->getRowDimension(5)->setRowHeight(24);
                $sheet->getRowDimension(6)->setRowHeight(19);
                $sheet->getRowDimension(7)->setRowHeight(30);
                $sheet->getRowDimension(8)->setRowHeight(22);
                $sheet->getRowDimension(9)->setRowHeight(8);
                $sheet->getRowDimension($this->headingRow)->setRowHeight(22);

                $sheet->setCellValue('A5', $shop ? $shop->shop_name : '');
                $sheet->setCellValue('A6', 'Contact Number: ' . ($shop ? $shop->contact_number : ''));
                $sheet->setCellValue('A7', 'Address: ' . ($shop ? $shop->address : ''));
                $sheet->setCellValue('A8', 'Updated Product Report as of ' . now()->format('F d, Y'));

                $sheet->getStyle('A1:K9')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFFFFF'],
                    ],
                ]);

                $sheet->getStyle('A5:K5')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 18,
                        'color' => ['rgb' => '7F1D1D'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                $sheet->getStyle('A6:K7')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => '111827'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                $sheet->getStyle('A8:K8')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'italic' => true,
                        'size' => 12,
                        'color' => ['rgb' => '800000'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEE2E2'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                $sheet->getStyle('A1:K9')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->freezePane('A' . ($this->headingRow + 1));

                $highestRow = $sheet->getHighestRow();

                $sheet->getStyle("A{$this->headingRow}:K{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'E5E7EB'],
                        ],
                    ],
                ]);

                $sheet->getStyle('A:K')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("A{$this->headingRow}:K{$this->headingRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('E:E')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('G:I')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                foreach ($this->categoryRows as $row) {
                    $sheet->mergeCells("A{$row}:K{$row}");

                    $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FFFFFF'],
                            'size' => 12,
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '6B7280'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                        ],
                    ]);
                }

                for ($row = $this->headingRow + 1; $row <= $highestRow; $row++) {
                    foreach (['G', 'H'] as $column) {
                        if (trim((string) $sheet->getCell("{$column}{$row}")->getValue()) === 'OUT OF STOCK') {
                            $sheet->getStyle("{$column}{$row}")->applyFromArray([
                                'font' => [
                                    'bold' => true,
                                    'color' => ['rgb' => 'DC2626'],
                                ],
                            ]);
                        }
                    }
                }
            },
        ];
    }

    private function getActiveShop()
    {
        if ($this->shop === null) {
            $this->shop = DB::table('shop')
                ->select('shop_name', 'shop_type_id', 'contact_number', 'address', 'status')
                ->where('status', 1)
                ->first();
        }

        return $this->shop;
    }

    private function logoPath()
    {
        $croppedLogo = public_path('img/MDR_LOGO_CROPPED.jpg');

        return file_exists($croppedLogo)
            ? $croppedLogo
            : public_path('img/MDR_LOGO.jpg');
    }
}
