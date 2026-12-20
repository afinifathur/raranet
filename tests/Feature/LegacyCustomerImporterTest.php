<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Services\CustomerCodeGenerator;
use App\Services\LegacyCustomerImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyCustomerImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_importer_parses_and_inserts_legacy_data_correctly(): void
    {
        $legacySample = <<<TSV
No	Id	Wilayah	Nama	Paket	No.Hp	User	Alamat	NIK	Setatus
1	USR-0001	SELATAN REL	Unsia	110000	62895365070425	
1/1/4:4-ZTEGC674A389-Unsia
Selatan Rumah	235	
ON
2	USR-0002	SELATAN REL	Hikba	110000	6282335348076	
1/1/4:19-ZTEGC8371E47-Hikba
JL. KASIAN GAMBIRONO KULON RT001/RW012	3509094104760008	
ON
8	USR-0008	SELATAN REL	Kasia	110000	6285731254218	
1/2/4:46-ZTEGCD1E765E-Kasia
DUSUN GAMBIRONO KULON RT002/RW012	3509092411020004	
HAPUS
186	USR-0186	LAPANGAN	Sri Wahyuni	110000	6283134766844	
1/3/8:55-ZTEGC868F3CF-SriWahyuni
DUSUN GAMBIRONO KULON RT002/RW002	#REF!	
ON
TSV;

        $importer = new LegacyCustomerImporter();
        $result = $importer->importString($legacySample);

        $this->assertEquals(4, $result['total_raw_records']);
        $this->assertEquals(4, $result['unique_customer_codes']);
        $this->assertEquals(4, Customer::count());
        $this->assertEquals(3, Customer::where('status', CustomerStatus::ACTIVE)->count());
        $this->assertEquals(1, Customer::where('status', CustomerStatus::INACTIVE)->count());

        // Check USR-0001
        $c1 = Customer::where('customer_code', 'USR-0001')->first();
        $this->assertNotNull($c1);
        $this->assertEquals('Unsia', $c1->name);
        $this->assertEquals('SELATAN REL', $c1->region->name);
        $this->assertEquals('1/1/4:4-ZTEGC674A389-Unsia', $c1->network_identifier);
        $this->assertEquals('Selatan Rumah', $c1->address);
        $this->assertEquals('235', $c1->nik);
        $this->assertEquals(CustomerStatus::ACTIVE, $c1->status);

        // Check USR-0008 (HAPUS -> INACTIVE, not soft deleted)
        $c8 = Customer::where('customer_code', 'USR-0008')->first();
        $this->assertNotNull($c8);
        $this->assertEquals(CustomerStatus::INACTIVE, $c8->status);
        $this->assertNull($c8->deleted_at);

        // Check USR-0186 (#REF! -> null NIK)
        $c186 = Customer::where('customer_code', 'USR-0186')->first();
        $this->assertNotNull($c186);
        $this->assertNull($c186->nik);
        $this->assertEquals('LAPANGAN', $c186->region->name);

        // Test CustomerCodeGenerator sequence continuity
        $generator = app(CustomerCodeGenerator::class);
        $this->assertEquals('USR-0187', $generator->generate());
    }

    public function test_importer_is_idempotent(): void
    {
        $legacySample = <<<TSV
No	Id	Wilayah	Nama	Paket	No.Hp	User	Alamat	NIK	Setatus
1	USR-0001	SELATAN REL	Unsia	110000	62895365070425	
1/1/4:4-ZTEGC674A389-Unsia
Selatan Rumah	235	
ON
TSV;

        $importer = new LegacyCustomerImporter();

        $importer->importString($legacySample);
        $this->assertEquals(1, Customer::count());
        $this->assertEquals(1, Region::count());
        $this->assertEquals(1, Package::count());

        // Re-run
        $importer->importString($legacySample);
        $this->assertEquals(1, Customer::count());
        $this->assertEquals(1, Region::count());
        $this->assertEquals(1, Package::count());
    }
}
