<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LegacyCustomerImporter
{
    /**
     * Import legacy customer data from file or string.
     *
     * @param string $filePath Absolute path to the legacy TXT/TSV file.
     * @return array Summary report of the import process.
     */
    public function importFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException("File tidak ditemukan pada path: {$filePath}");
        }

        $content = file_get_contents($filePath);

        return $this->importString($content);
    }

    /**
     * Import legacy customer data from raw text string.
     */
    public function importString(string $content): array
    {
        $rawRecords = $this->parseContent($content);

        $warnings = [];
        $seenCodes = [];
        $regionCache = [];
        $packageCache = [];

        $importedCount = 0;
        $failedCount = 0;

        DB::beginTransaction();

        try {
            foreach ($rawRecords as $rec) {
                $rawNo = $rec['no'];
                $code = $rec['code'];
                $wilayahName = $rec['wilayah'];
                $nama = $rec['name'];
                $paketNominal = $rec['paket_nominal'];
                $price = $rec['price'];
                $rawPhone = $rec['phone'];
                $rawUser = $rec['network_identifier'];
                $rawAddress = $rec['address'];
                $rawNik = $rec['nik'];
                $rawStatus = $rec['status'];

                // 1. Check & Cache Region
                if (!isset($regionCache[$wilayahName])) {
                    $region = Region::firstOrCreate(['name' => $wilayahName]);
                    $regionCache[$wilayahName] = $region->id;
                }
                $regionId = $regionCache[$wilayahName];

                // 2. Check & Cache Package
                $priceKey = (string) $price;
                if (!isset($packageCache[$priceKey])) {
                    $pkg = Package::where('price', $price)->first();
                    if (!$pkg) {
                        $packageName = $price > 0
                            ? 'Paket Rp ' . number_format($price, 0, ',', '.')
                            : 'Paket Gratis (Rp 0)';

                        $pkg = Package::create([
                            'name' => $packageName,
                            'speed_mbps' => null,
                            'price' => $price,
                            'is_active' => true,
                        ]);
                    }
                    $packageCache[$priceKey] = $pkg->id;
                }
                $packageId = $packageCache[$priceKey];

                // 3. Handle Duplicate Customer Code in File
                if (isset($seenCodes[$code])) {
                    $warnings[] = [
                        'row' => $rawNo,
                        'customer_code' => $code,
                        'issue' => "Duplicate customer_code {$code} (first at row {$seenCodes[$code]}), synced/updated customer record",
                    ];
                } else {
                    $seenCodes[$code] = $rawNo;
                }

                // 4. Handle NIK
                $nik = $rawNik;
                if ($nik === '#REF!' || $nik === '-' || $nik === '') {
                    if ($nik === '#REF!') {
                        $warnings[] = [
                            'row' => $rawNo,
                            'customer_code' => $code,
                            'issue' => 'NIK is #REF! -> imported with NULL NIK',
                        ];
                    }
                    $nik = null;
                } elseif (!preg_match('/^\d{16}$/', $nik)) {
                    $warnings[] = [
                        'row' => $rawNo,
                        'customer_code' => $code,
                        'issue' => "NIK length/format anomalous ('{$nik}') -> stored as legacy value",
                    ];
                }

                // 5. Handle Phone
                $phone = $rawPhone;
                if ($phone === '' || $phone === '-' || $phone === '#ERROR!') {
                    $warnings[] = [
                        'row' => $rawNo,
                        'customer_code' => $code,
                        'issue' => "Phone number empty or invalid ('{$rawPhone}') -> stored as empty string",
                    ];
                    $phone = '';
                } elseif ($phone === '62' || $phone === '628' || strlen($phone) < 8 || !is_numeric($phone)) {
                    $warnings[] = [
                        'row' => $rawNo,
                        'customer_code' => $code,
                        'issue' => "Phone number incomplete/anomalous ('{$phone}') -> stored as legacy value",
                    ];
                }

                // 6. Map Status
                $statusEnum = match (strtoupper($rawStatus)) {
                    'ON', 'GERATIS' => CustomerStatus::ACTIVE,
                    'HAPUS', 'ISOLIR' => CustomerStatus::INACTIVE,
                    default => CustomerStatus::ACTIVE,
                };

                if (!in_array(strtoupper($rawStatus), ['ON', 'HAPUS'], true)) {
                    $warnings[] = [
                        'row' => $rawNo,
                        'customer_code' => $code,
                        'issue' => "Legacy status '{$rawStatus}' mapped to '{$statusEnum->value}'",
                    ];
                }

                // 7. Save / Update Customer Record (Idempotent without overwriting operational fields)
                $syncedAttributes = [
                    'region_id' => $regionId,
                    'package_id' => $packageId,
                    'name' => $nama,
                    'phone' => $phone,
                    'address' => $rawAddress ?: null,
                    'nik' => $nik,
                    'network_identifier' => $rawUser ?: null,
                    'status' => $statusEnum,
                ];

                $existingCustomer = Customer::withTrashed()
                    ->where('customer_code', $code)
                    ->first();

                if ($existingCustomer) {
                    $existingCustomer->update($syncedAttributes);
                } else {
                    Customer::create(array_merge($syncedAttributes, [
                        'customer_code' => $code,
                        'billing_day' => 4,
                        'started_at' => now()->toDateString(),
                        'ended_at' => null,
                    ]));
                }

                $importedCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // Summary calculations
        $totalCustomers = Customer::count();
        $activeCustomers = Customer::where('status', CustomerStatus::ACTIVE)->count();
        $inactiveCustomers = Customer::where('status', CustomerStatus::INACTIVE)->count();
        $totalRegions = Region::count();
        $totalPackages = Package::count();

        return [
            'total_raw_records' => count($rawRecords),
            'unique_customer_codes' => count($seenCodes),
            'imported_records_processed' => $importedCount,
            'total_customers_in_db' => $totalCustomers,
            'active_customers' => $activeCustomers,
            'inactive_customers' => $inactiveCustomers,
            'total_regions' => $totalRegions,
            'total_packages' => $totalPackages,
            'total_warnings' => count($warnings),
            'failed_records' => $failedCount,
            'warnings' => $warnings,
        ];
    }

    /**
     * Parse the raw TSV/multiline string into structured record arrays.
     */
    public function parseContent(string $content): array
    {
        preg_match_all('/(?:^|\r?\n)(\d+)\t(USR-\d+)\t/m', $content, $matches, PREG_OFFSET_CAPTURE);
        $total = count($matches[0]);

        $records = [];

        for ($i = 0; $i < $total; $i++) {
            $start = $matches[0][$i][1];
            if ($content[$start] === "\n" || $content[$start] === "\r") {
                while ($start < strlen($content) && ($content[$start] === "\n" || $content[$start] === "\r")) {
                    $start++;
                }
            }

            $end = ($i + 1 < $total) ? $matches[0][$i + 1][1] : strlen($content);
            $chunk = trim(substr($content, $start, $end - $start));

            $lines = explode("\n", $chunk);
            $lines = array_map(fn($l) => rtrim($l, "\r"), $lines);

            $line0Tabs = explode("\t", $lines[0]);
            $rawNo = trim($line0Tabs[0] ?? '');
            $code = trim($line0Tabs[1] ?? '');
            $wilayah = trim($line0Tabs[2] ?? '');
            $nama = trim($line0Tabs[3] ?? '');
            $paketNominal = trim($line0Tabs[4] ?? '0');
            $rawPhone = trim($line0Tabs[5] ?? '');

            // Line 1 is User / network_identifier
            $rawUser = isset($lines[1]) ? trim($lines[1]) : '';

            // Line 2 is Alamat \t NIK
            $line2 = $lines[2] ?? '';
            $line2Tabs = explode("\t", $line2);

            $rawAddress = '';
            $rawNik = '';

            if (count($line2Tabs) >= 3) {
                $rawAddress = trim($line2Tabs[0]);
                $rawNik = trim($line2Tabs[1]);
            } elseif (count($line2Tabs) === 2) {
                $firstVal = trim($line2Tabs[0]);
                // If firstVal is a long numeric string or #REF! and 2nd is empty, it's NIK without Address
                if (preg_match('/^\d{10,}$/', $firstVal) || $firstVal === '#REF!') {
                    $rawAddress = '';
                    $rawNik = $firstVal;
                } else {
                    $rawAddress = $firstVal;
                    $rawNik = trim($line2Tabs[1]);
                }
            } elseif (count($line2Tabs) === 1) {
                $rawAddress = trim($line2Tabs[0]);
                $rawNik = '';
            }

            // Line 3 is Status (defaults to ON if omitted)
            $rawStatus = isset($lines[3]) ? trim($lines[3]) : 'ON';

            // Clean price
            $price = (float) preg_replace('/[^\d.]/', '', $paketNominal);

            $records[] = [
                'no' => $rawNo,
                'code' => $code,
                'wilayah' => $wilayah,
                'name' => $nama,
                'paket_nominal' => $paketNominal,
                'price' => $price,
                'phone' => $rawPhone,
                'network_identifier' => $rawUser,
                'address' => $rawAddress,
                'nik' => $rawNik,
                'status' => $rawStatus,
            ];
        }

        return $records;
    }
}
