<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateFingerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_tanpa_session_ditolak(): void
    {
        $payload = [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ];

        $this->postJson('/finger-access', $payload)->assertUnauthorized();
        $this->post('/finger-access', $payload)->assertRedirect('/login');
    }

    public function test_store_dengan_session_menyimpan_target_pemantauan_baru_dengan_status_unknown(): void
    {
        $this->loginAsAdmin();

        $response = $this->postJson('/finger-access', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.unit', 'GBB Penicillin')
            ->assertJsonPath('data.kode_ruangan', 'R.140')
            ->assertJsonPath('data.nama_ruangan', 'PRINTED MATERIAL STORAGE AREA')
            ->assertJsonPath('data.ip_address', '192.168.202.23')
            ->assertJsonPath('data.port', 4370)
            ->assertJsonPath('data.status', 'unknown');

        $this->assertDatabaseHas('finger_accesses', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
            'status' => 'unknown',
        ]);
    }

    public function test_store_dengan_nama_ruangan_kosong_atau_tidak_dikirim_menyimpan_null(): void
    {
        $this->loginAsAdmin();

        $this->postJson('/finger-access', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ])->assertCreated()
            ->assertJsonPath('data.nama_ruangan', null);

        $this->postJson('/finger-access', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => '',
            'ip_address' => '192.168.202.24',
            'port' => 8080,
        ])->assertCreated()
            ->assertJsonPath('data.nama_ruangan', null);

        $this->assertDatabaseHas('finger_accesses', [
            'ip_address' => '192.168.202.23',
            'nama_ruangan' => null,
        ]);
        $this->assertDatabaseHas('finger_accesses', [
            'ip_address' => '192.168.202.24',
            'nama_ruangan' => null,
        ]);
    }

    public function test_store_memvalidasi_semua_field_wajib_dan_format(): void
    {
        $this->loginAsAdmin();

        $this->postJson('/finger-access', [
            'unit' => '',
            'kode_ruangan' => '',
            'nama_ruangan' => ['bukan-string'],
            'ip_address' => 'bukan-ip',
            'port' => 'abc',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['unit', 'kode_ruangan', 'nama_ruangan', 'ip_address', 'port']);

        $this->postJson('/finger-access', [
            'unit' => ['bukan-string'],
            'kode_ruangan' => ['bukan-string'],
            'ip_address' => '999.999.999.999',
            'port' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['unit', 'kode_ruangan', 'ip_address', 'port']);

        $this->postJson('/finger-access', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'ip_address' => '192.168.202.23',
            'port' => 65536,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['port']);

        $this->postJson('/finger-access', [
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'ip_address' => '192.168.202.23',
            'port' => 80.5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['port']);
    }

    public function test_store_menerima_ipv6_yang_valid(): void
    {
        $this->loginAsAdmin();

        $this->postJson('/finger-access', [
            'unit' => 'Server Room',
            'kode_ruangan' => 'SRV-01',
            'ip_address' => '2001:db8::1',
            'port' => 443,
        ])->assertCreated()
            ->assertJsonPath('data.ip_address', '2001:db8::1')
            ->assertJsonPath('data.port', 443);

        $this->assertDatabaseHas('finger_accesses', [
            'ip_address' => '2001:db8::1',
            'port' => 443,
        ]);
    }

    public function test_store_mengizinkan_ip_sama_dengan_port_berbeda_dan_menolak_duplikat_ip_port(): void
    {
        $this->loginAsAdmin();

        $this->postJson('/finger-access', [
            'unit' => 'Server Room',
            'kode_ruangan' => 'SRV-01',
            'nama_ruangan' => 'Finger Utama',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ])->assertCreated();

        $this->postJson('/finger-access', [
            'unit' => 'Server Room',
            'kode_ruangan' => 'SRV-02',
            'nama_ruangan' => 'Web Admin',
            'ip_address' => '192.168.202.23',
            'port' => 8080,
        ])->assertCreated();

        $this->assertSame(2, FingerAccess::count());

        $this->postJson('/finger-access', [
            'unit' => 'Server Room',
            'kode_ruangan' => 'SRV-03',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ip_address']);

        $this->assertSame(2, FingerAccess::count());
    }

    public function test_dashboard_menampilkan_tombol_dan_modal_tambah_server_dengan_datalist_unit(): void
    {
        $this->loginAsAdmin();

        FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
            'status' => 'unknown',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="open-add-modal"', false);
        $response->assertSee('id="add-server-modal"', false);
        $response->assertSee('name="unit"', false);
        $response->assertSee('list="unit-options"', false);
        $response->assertSee('<datalist id="unit-options">', false);
        $response->assertSee('<option value="GBB Penicillin">', false);
        $response->assertSee('name="kode_ruangan"', false);
        $response->assertSee('name="nama_ruangan"', false);
        $response->assertSee('name="ip_address"', false);
        $response->assertSee('name="port"', false);
        $response->assertSee('value="4370"', false);
        $response->assertSee('id="close-add-modal"', false);
        $response->assertSee('id="cancel-add-modal"', false);
        $response->assertSee('var storeUrl = "'.route('finger-access.store').'"', false);
    }
}
