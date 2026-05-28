<?php

namespace App\Service;

use App\Entity\Summit;
use App\Repository\RegistrationRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function __construct(
        private RegistrationRepository $registrationRepository,
    ) {}

    public function exportRegistrations(Summit $summit): StreamedResponse
    {
        $registrations = $this->registrationRepository->findBySummitSorted($summit, 'lastName', 'ASC');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Registrations');

        // Header row styling
        $headers = ['#', 'Ticket No.', 'Title', 'First Name', 'Last Name', 'Email', 'Phone', 'Company', 'Job Title', 'Meal', 'Special Requirements', 'Status', 'Registered At', 'Newsletter'];

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1B3A6B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];

        foreach ($headers as $col => $header) {
            $cell = $sheet->getCellByColumnAndRow($col + 1, 1);
            $cell->setValue($header);
            $sheet->getStyleByColumnAndRow($col + 1, 1)->applyFromArray($headerStyle);
        }

        // Data rows
        foreach ($registrations as $row => $reg) {
            $rowNum = $row + 2;
            $rowData = [
                $row + 1,
                $reg->getTicketNumber(),
                $reg->getTitle(),
                $reg->getFirstName(),
                $reg->getLastName(),
                $reg->getEmail(),
                $reg->getPhone(),
                $reg->getCompany(),
                $reg->getJobTitle(),
                $reg->getMealPreferenceLabel(),
                $reg->getSpecialRequirements(),
                $reg->getStatus(),
                $reg->getRegisteredAt()?->format('Y-m-d H:i'),
                $reg->isNewsletterConsent() ? 'Yes' : 'No',
            ];

            foreach ($rowData as $col => $value) {
                $sheet->getCellByColumnAndRow($col + 1, $rowNum)->setValue($value);
            }

            // Alternate row colors
            if ($row % 2 === 0) {
                $sheet->getStyleByColumnAndRow(1, $rowNum, count($headers), $rowNum)->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF0F4FF']],
                ]);
            }
        }

        // Auto-size columns
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        // Summit info sheet
        $infoSheet = $spreadsheet->createSheet();
        $infoSheet->setTitle('Summit Info');
        $infoSheet->setCellValue('A1', 'Summit');
        $infoSheet->setCellValue('B1', $summit->getTitle());
        $infoSheet->setCellValue('A2', 'City');
        $infoSheet->setCellValue('B2', $summit->getCity());
        $infoSheet->setCellValue('A3', 'Date');
        $infoSheet->setCellValue('B3', $summit->getEventDate()?->format('d.m.Y'));
        $infoSheet->setCellValue('A4', 'Capacity');
        $infoSheet->setCellValue('B4', $summit->getCapacity());
        $infoSheet->setCellValue('A5', 'Total Registrations');
        $infoSheet->setCellValue('B5', count($registrations));
        $infoSheet->setCellValue('A6', 'Exported At');
        $infoSheet->setCellValue('B6', (new \DateTime())->format('Y-m-d H:i:s'));

        $filename = 'registrations_' . $summit->getCity() . '_' . date('Ymd') . '.xlsx';

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
