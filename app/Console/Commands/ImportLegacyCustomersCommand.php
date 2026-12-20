<?php

namespace App\Console\Commands;

use App\Services\LegacyCustomerImporter;
use Illuminate\Console\Command;

class ImportLegacyCustomersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'raranet:import-legacy-customers {path? : Path to legacy customers file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import legacy customers from Google Apps Script TXT/TSV export into database';

    /**
     * Execute the console command.
     */
    public function handle(LegacyCustomerImporter $importer): int
    {
        $path = $this->argument('path') ?? base_path('database/data/legacy_customers.txt');

        if (!file_exists($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return Command::FAILURE;
        }

        $this->info("Memulai import data pelanggan legacy dari: {$path}");

        $result = $importer->importFile($path);

        $this->info("--------------------------------------------------");
        $this->info("IMPORT DATA PELANGGAN LEGACY SELESAI");
        $this->info("--------------------------------------------------");
        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Total Record Legacy (File)', $result['total_raw_records']],
                ['Customer Code Unik', $result['unique_customer_codes']],
                ['Record Diproses', $result['imported_records_processed']],
                ['Total Pelanggan di Database', $result['total_customers_in_db']],
                ['Pelanggan ACTIVE', $result['active_customers']],
                ['Pelanggan INACTIVE', $result['inactive_customers']],
                ['Total Wilayah (Regions)', $result['total_regions']],
                ['Total Paket (Packages)', $result['total_packages']],
                ['Total Warning Dicatat', $result['total_warnings']],
                ['Total Record Gagal', $result['failed_records']],
            ]
        );

        if (!empty($result['warnings'])) {
            $this->warn("\nBeberapa sampel warning (20 data pertama):");
            $sampleWarnings = array_slice($result['warnings'], 0, 20);
            $warningRows = array_map(fn($w) => [$w['row'], $w['customer_code'], $w['issue']], $sampleWarnings);
            $this->table(['Row', 'Customer Code', 'Deskripsi Warning'], $warningRows);
        }

        return Command::SUCCESS;
    }
}
