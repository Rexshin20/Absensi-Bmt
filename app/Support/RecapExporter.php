<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecapExporter
{
    public function csv(array $report): StreamedResponse
    {
        $filename = 'rekap-absensi-'.$report['month'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['REKAP ABSENSI BULANAN'], ';');
            fputcsv($out, [
                'Periode', $report['periodLabel'].($report['cutoffLabel'] ? ' ('.$report['cutoffLabel'].')' : ''),
            ], ';');

            foreach ($report['groups'] as $group) {
                fwrite($out, "\r\n");
                fputcsv($out, [$group['label']], ';');
                $headers = ['No', 'Nama Santri', 'Masuk Tepat Waktu', 'Masuk Terlambat', 'Tidak Masuk'];
                if ($group['givesAllowance']) {
                    $headers[] = 'Uang Perhari';
                }
                $headers[] = 'Keterangan';
                fputcsv($out, $headers, ';');

                foreach ($group['rows'] as $row) {
                    $values = [$row['no'], $row['name'], $row['present'], $row['late'], $row['absent']];
                    if ($group['givesAllowance']) {
                        $values[] = $row['uang_perhari'];
                    }
                    $values[] = $row['note'];
                    fputcsv($out, $values, ';');
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(array $report): void
    {
        $fontName = 'Times New Roman';

        $options = new Options();
        $options->DEFAULT_ROW_STYLE->setFontName($fontName)->setFontSize(11);
        $options->setColumnWidth(8, 1);
        $options->setColumnWidth(26, 2);
        $options->setColumnWidth(16, 3);
        $options->setColumnWidth(16, 4);
        $options->setColumnWidth(14, 5);
        $options->setColumnWidth(18, 6);
        $options->setColumnWidth(30, 7);
        $options->setPageSetup(new PageSetup(PageOrientation::PORTRAIT, PaperSize::A4, 0, 1));
        $options->setPageMargin(new PageMargin());

        $writer = new Writer($options);
        $writer->openToBrowser('rekap-absensi-'.$report['month'].'.xlsx');
        $writer->getCurrentSheet()
            ->setName('Rekap Absensi')
            ->setSheetView((new SheetView())->setShowGridLines(false));

        $border = new Border(
            new BorderPart(Border::LEFT, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::RIGHT, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::TOP, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::BOTTOM, 'FF000000', Border::WIDTH_THIN),
        );

        $titleStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setFontSize(14)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $labelStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $valueStyle = (new Style())
            ->setFontName($fontName)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $headerStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setBackgroundColor('FF92D050')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText()
            ->setBorder($border);
        $nameStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $centerStyle = (new Style())
            ->setFontName($fontName)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $moneyStyle = (new Style())
            ->setFontName($fontName)
            ->setFormat('"Rp" #,##0.00')
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($border);
        $noteStyle = (new Style())
            ->setFontName($fontName)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText()
            ->setBorder($border);
        $officeStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setFontSize(11)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
        $headingStyle = (new Style())
            ->setFontName($fontName)
            ->setFontBold()
            ->setFontSize(10)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        $row = 1;

        foreach ($report['groups'] as $group) {
            $lastCol = 6;

            $headingCells = fn (string $text, Style $style) => array_merge(
                [Cell::fromValue($text, $style)],
                array_map(fn () => Cell::fromValue(null, $style), range(1, $lastCol)),
            );

            $options->mergeCells(0, $row, $lastCol, $row);
            $writer->addRow((new Row($headingCells('DAFTAR HADIR SANTRI '.strtoupper($group['label']), $officeStyle)))->setHeight(20));
            $row++;

            $options->mergeCells(0, $row, $lastCol, $row);
            $writer->addRow((new Row($headingCells('KSPPS BMT SUMUR CINDE BAROKAH', $headingStyle)))->setHeight(18));
            $row++;

            $options->mergeCells(0, $row, $lastCol, $row);
            $writer->addRow((new Row($headingCells($report['endDateLabel'].' ('.$group['workDays'].' Hari)', $headingStyle)))->setHeight(18));
            $row++;

            $options->mergeCells(0, $row, 0, $row + 1);
            $options->mergeCells(1, $row, 1, $row + 1);
            $options->mergeCells(2, $row, 3, $row);
            $options->mergeCells(4, $row, 4, $row + 1);
            if ($group['givesAllowance']) {
                $options->mergeCells(5, $row, 5, $row + 1);
                $options->mergeCells(6, $row, 6, $row + 1);
            } else {
                // Kolom keterangan memakai dua kolom sekaligus supaya lega.
                $options->mergeCells(5, $row, 6, $row + 1);
            }

            $writer->addRow((new Row([
                Cell::fromValue('No.', $headerStyle),
                Cell::fromValue('NAMA SANTRI', $headerStyle),
                Cell::fromValue('MASUK', $headerStyle),
                Cell::fromValue(null, $headerStyle),
                Cell::fromValue('TIDAK MASUK', $headerStyle),
                Cell::fromValue($group['givesAllowance'] ? 'UANG KEHADIRAN' : 'KETERANGAN', $headerStyle),
                Cell::fromValue($group['givesAllowance'] ? 'KETERANGAN' : null, $headerStyle),
            ]))->setHeight(20));

            $writer->addRow((new Row([
                Cell::fromValue(null, $headerStyle),
                Cell::fromValue(null, $headerStyle),
                Cell::fromValue('TEPAT WAKTU', $headerStyle),
                Cell::fromValue('TERLAMBAT', $headerStyle),
                Cell::fromValue(null, $headerStyle),
                Cell::fromValue(null, $headerStyle),
                Cell::fromValue(null, $headerStyle),
            ]))->setHeight(24));
            $row += 2;

            foreach ($group['rows'] as $data) {
                $cells = [
                    Cell::fromValue($data['no'], $centerStyle),
                    Cell::fromValue($data['name'], $nameStyle),
                    Cell::fromValue($data['present'], $centerStyle),
                    Cell::fromValue($data['late'], $centerStyle),
                    Cell::fromValue($data['absent'], $centerStyle),
                ];
                if ($group['givesAllowance']) {
                    $cells[] = Cell::fromValue($data['uang_perhari'], $moneyStyle);
                }
                $cells[] = Cell::fromValue($data['note'], $noteStyle);
                $cells[] = Cell::fromValue(null, $noteStyle);

                if (! $group['givesAllowance']) {
                    $options->mergeCells(5, $row, 6, $row);
                }

                // Tinggi baris mengikuti panjang keterangan supaya tidak terpotong.
                $noteWidth = $group['givesAllowance'] ? 26 : 40;
                $noteLines = max(1, (int) ceil(mb_strlen($data['note']) / $noteWidth));

                $writer->addRow((new Row($cells))->setHeight(max(20, $noteLines * 15)));
                $row++;
            }

            $writer->addRow((new Row([Cell::fromValue(null)]))->setHeight(8));
            $row++;
        }

        $writer->close();
    }

    public function pdf(array $report)
    {
        $pdf = Pdf::loadView('attendances.recap-pdf', $report)
            ->setPaper('a4', 'portrait');

        return $pdf->download('rekap-absensi-'.$report['month'].'.pdf');
    }
}
