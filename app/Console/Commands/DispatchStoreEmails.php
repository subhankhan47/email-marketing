<?php

namespace App\Console\Commands;

use App\Mail\AppPromotionMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DispatchStoreEmails extends Command
{
    protected $signature = 'email:dispatch
                            {type : The App column header (e.g., "SFRewardbar")}
                            {--from=2 : Start row (default 2 to skip header)}
                            {--to=100 : End row}
                            {--file=storage/app/stores.xlsx : Path to Excel file}
                            {--only-pending : Send only where status is not done}';

    protected $description = 'Dispatch marketing emails for any app column and update Excel status';

    public function handle()
    {
        $type = $this->argument('type');
        $from = (int) $this->option('from');
        $to = (int) $this->option('to');
        $filePath = $this->option('file');
        $onlyPending = $this->option('only-pending');

        $this->info("Opening file: $filePath");

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $headerRow = 1;
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);

        $appColumnLetter = null;

        // find the matching "App" column
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $cellValue = trim((string) $sheet->getCellByColumnAndRow($col, $headerRow)->getValue());
            if (strtolower($cellValue) === strtolower($type)) {
                $appColumnLetter = Coordinate::stringFromColumnIndex($col);
                break;
            }
        }

        if (!$appColumnLetter) {
            $this->error("❌ Column with header '$type' not found in Excel sheet.");
            return;
        }

        $this->info("📨 Dispatching emails for app: $type (Column: $appColumnLetter)");

        $sentCount = 0;

        for ($row = $from; $row <= $to; $row++) {
            $brand = trim((string) $sheet->getCell("A$row")->getValue()); // Brand Name
            $emails = [
                trim((string) $sheet->getCell("B$row")->getValue()), // Email 1
                trim((string) $sheet->getCell("C$row")->getValue()), // Email 2
                trim((string) $sheet->getCell("D$row")->getValue()), // Email 3
            ];

            // Skip completely empty rows
            if (empty($brand) && empty(implode('', $emails))) {
                continue;
            }

            $status = trim((string) $sheet->getCell("{$appColumnLetter}{$row}")->getValue());

            if ($onlyPending && strtolower(trim($status)) === 'done') {
                continue;
            }

            // filter valid emails
            $validEmails = array_filter($emails, function ($email) {
                return filter_var($email, FILTER_VALIDATE_EMAIL);
            });

            if (empty($validEmails)) {
                $this->warn("⚠️ No valid email at row $row (Brand: $brand)");
                continue;
            }

            try {
                Mail::to($validEmails)->send(new AppPromotionMail($brand, $type));
                $sheet->setCellValue("{$appColumnLetter}{$row}", 'done');
                $sentCount++;

                $this->info("✅ Email sent to $brand (" . implode(", ", $validEmails) . ")");
                \Log::info("Email sent", [
                    'brand' => $brand,
                    'emails' => $validEmails,
                    'app' => $type,
                ]);
            } catch (\Throwable $e) {
                $this->error("❌ Failed to send email at row $row (" . implode(", ", $validEmails) . "): " . $e->getMessage());
                \Log::error("Email failed", [
                    'brand' => $brand,
                    'emails' => $validEmails,
                    'app' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($filePath);

        $this->info("🎉 Finished! Total emails sent: $sentCount");
    }
}
