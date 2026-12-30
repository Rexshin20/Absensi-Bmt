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

class DailyReportExporter
{
    public function csv(array $report): StreamedResponse
    {
        $filename = 'laporan-harian-absensi-'.$report['date'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['LAPORAN HARIAN ABSENSI'], ';');
            fputcsv($out, ['Tanggal', $report['dateLabel']], ';');
            fputcsv($out, ['Lokasi', $report['officeLabel']], ';');

            if ($report['holidayLabel']) {
                fputcsv($out, ['Hari Libur', $report['holidayLabel']], ';');
            }

            foreach ($report['groups'] as $group) {
                fwrite($out, "\r\n");
                fputcsv($out, ['DAFTAR HADIR SANTRI '.strtoupper($group['label'])], ';');

                $headers = ['No', 'Nama Santri', 'Jam Absen', 'Status', 'Lokasi'];
                if ($group['givesAllowance']) {
                    $headers[] = 'Uang Kehadiran';
                }
                $headers[] = 'Keterangan';
                fputcsv($out, $headers, ';');

                foreach ($group['rows'] as $row) {
                    $values = [$row['no'], $row['name'], $row['times'], $row['status'], $row['location']];
                    if ($group['givesAllowance']) {
                        $values[] = $row['allowance'];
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
        $options->setColumnWidth(20, 3);
        $options->setColumnWidth(16, 4);
        $options->setColumnWidth(30, 5);
        $options->setColumnWidth(18, 6);
        $options->setColumnWidth(30, 7);
        $options->setPageSetup(new PageSetup(PageOrientation::PORTRAIT, PaperSize::A4, 0, 1));
        $options->setPageMargin(new PageMargin());

        $writer = new Writer($options);
        $writer->openToBrowser('laporan-harian-absensi-'.$report['date'].'.xlsx');
        $writer->getCurrentSheet()
            ->setName('Laporan Harian')
            ->setSheetView((new SheetView())->setShowGridLines(false));

        $border = new Border(
            new BorderPart(Border::LEFT, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::RIGHT, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::TOP, 'FF000000', Border::WIDTH_THIN),
            new BorderPart(Border::BOTTOM, 'FF000000', Border::WIDTH_THIN),
        );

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
            $writer->addRow((new Row($headingCells($report['dateLabelUpper'], $headingStyle)))->setHeight(18));
            $row++;

            $headerCells = [
                Cell::fromValue('No.', $headerStyle),
                Cell::fromValue('NAMA SANTRI', $headerStyle),
                Cell::fromValue('JAM ABSEN', $headerStyle),
                Cell::fromValue('STATUS', $headerStyle),
                Cell::fromValue('LOKASI', $headerStyle),
            ];

            if ($group['givesAllowance']) {
                $headerCells[] = Cell::fromValue('UANG KEHADIRAN', $headerStyle);
                $headerCells[] = Cell::fromValue('KETERANGAN', $headerStyle);
            } else {
                $options->mergeCells(5, $row, 6, $row);
                $headerCells[] = Cell::fromValue('KETERANGAN', $headerStyle);
                $headerCells[] = Cell::fromValue(null, $headerStyle);
            }

            $writer->addRow((new Row($headerCells))->setHeight(24));
            $row++;

            foreach ($group['rows'] as $data) {
                $cells = [
                    Cell::fromValue($data['no'], $centerStyle),
                    Cell::fromValue($data['name'], $nameStyle),
                    Cell::fromValue($data['times'], $centerStyle),
                    Cell::fromValue($data['status'], $centerStyle),
                    Cell::fromValue($data['location'], $noteStyle),
                ];

                if ($group['givesAllowance']) {
                    $cells[] = Cell::fromValue($data['allowance'], $moneyStyle);
                    $cells[] = Cell::fromValue($data['note'], $noteStyle);
                } else {
                    $options->mergeCells(5, $row, 6, $row);
                    $cells[] = Cell::fromValue($data['note'], $noteStyle);
                    $cells[] = Cell::fromValue(null, $noteStyle);
                }

                $locationLines = max(1, (int) ceil(mb_strlen($data['location']) / 34));
                $noteWidth = $group['givesAllowance'] ? 30 : 52;
                $noteLines = max(1, (int) ceil(mb_strlen($data['note']) / $noteWidth));

                $writer->addRow((new Row($cells))->setHeight(max(20, max($locationLines, $noteLines) * 15)));
                $row++;
            }

            $writer->addRow((new Row([Cell::fromValue(null)]))->setHeight(8));
            $row++;
        }

        $writer->close();
    }

    public function pdf(array $report)
    {
        $pdf = Pdf::loadView('attendances.daily-pdf', $report)
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-harian-absensi-'.$report['date'].'.pdf');
    }
}
