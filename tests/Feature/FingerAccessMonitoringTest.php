<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use App\Services\DeviceStatusChecker;
use App\Services\DeviceUptime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FingerAccessMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function makeDevice(array $overrides = []): FingerAccess
    {
        return FingerAccess::create(array_merge([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'status' => 'unknown',
        ], $overrides));
    }

    public function test_index_page_menampilkan_judul_monitoring(): void
    {
        $this->loginAsAdmin();

        $this->makeDevice();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Monitoring Finger Akses Unit 2');
        $response->assertSee('PT Sanbe Farma Unit 2');
        $response->assertSee('192.168.202.23');
    }

    public function test_dashboard_menampilkan_ip_dan_port_serta_mendukung_pencarian_ip_port(): void
    {
        $this->loginAsAdmin();

        $this->makeDevice([
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'FINGER UTAMA',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
        ]);

        $this->makeDevice([
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => 'SERVER HTTP',
            'ip_address' => '192.168.202.23',
            'port' => 8080,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<td class="mono">192.168.202.23:4370</td>', false);
        $response->assertSee('<td class="mono">192.168.202.23:8080</td>', false);
        $response->assertSee('192.168.202.23:4370', false);
        $response->assertSee('192.168.202.23:8080', false);
        $response->assertSee('data-search="r.140 finger utama 192.168.202.23:4370"', false);
        $response->assertSee('data-search="r.141 server http 192.168.202.23:8080"', false);
    }

    public function test_endpoint_data_mengembalikan_json_sesuai_kontrak(): void
    {
        $this->loginAsAdmin();

        $this->travelTo(Carbon::parse('2026-12-01 10:22:31'));

        $this->makeDevice([
            'status' => 'online',
            'last_checked_at' => now(),
        ]);

        $this->makeDevice([
            'kode_ruangan' => 'R.135A',
            'nama_ruangan' => 'VACANT',
            'ip_address' => '192.168.202.24',
            'port' => 8080,
            'status' => 'offline',
            'last_checked_at' => now(),
        ]);

        $this->makeDevice([
            'kode_ruangan' => 'R.134',
            'nama_ruangan' => 'REJECTED MATERIAL STORAGE',
            'ip_address' => '192.168.202.21',
            'status' => 'unknown',
        ]);

        $response = $this->getJson('/finger-access/data');

        $response->assertOk()
            ->assertJsonPath('updated_at', '01-12-2026 10:22:31')
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.online', 1)
            ->assertJsonPath('summary.offline', 1)
            ->assertJsonPath('summary.unknown', 1)
            ->assertJsonPath('units.0.name', 'GBB Penicillin')
            ->assertJsonPath('units.0.devices.0.status', 'unknown')
            ->assertJsonPath('units.0.devices.0.port', 4370)
            ->assertJsonPath('units.0.devices.1.status', 'offline')
            ->assertJsonPath('units.0.devices.1.port', 8080)
            ->assertJsonPath('units.0.devices.2.status', 'online')
            ->assertJsonPath('units.0.devices.2.port', 4370)
            ->assertJsonStructure([
                'updated_at',
                'summary' => ['total', 'online', 'offline', 'unknown'],
                'units' => [
                    [
                        'name',
                        'devices' => [
                            ['kode_ruangan', 'nama_ruangan', 'ip_address', 'port', 'status', 'last_checked_at', 'uptime_24h'],
                        ],
                    ],
                ],
            ]);
    }

    public function test_export_csv_mengembalikan_header_yang_benar(): void
    {
        $this->loginAsAdmin();

        $this->makeDevice([
            'status' => 'online',
            'last_checked_at' => now(),
        ]);

        $this->makeDevice([
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => 'SERVER HTTP',
            'port' => 8080,
            'status' => 'offline',
            'last_checked_at' => now(),
        ]);

        $response = $this->get('/finger-access/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString(
            'unit,kode_ruangan,nama_ruangan,ip_address,port,status,last_checked_at,uptime_24h',
            $csv
        );
        $this->assertStringContainsString('GBB Penicillin', $csv);
        $this->assertStringContainsString('192.168.202.23,4370,online', $csv);
        $this->assertStringContainsString('192.168.202.23,8080,offline', $csv);
    }

    public function test_finger_check_menulis_satu_log_per_perubahan_status(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $online = $this->makeDevice();
        $offline = $this->makeDevice([
            'kode_ruangan' => 'R.135A',
            'ip_address' => '192.168.202.24',
        ]);

        $results = [
            '192.168.202.23:4370' => true,
            '192.168.202.24:4370' => false,
        ];

        $this->mock(DeviceStatusChecker::class, function ($mock) use ($results) {
            $mock->shouldReceive('checkMany')->once()->andReturn($results);
        });

        $this->artisan('finger:check')->assertExitCode(0);

        $this->assertSame('online', $online->fresh()->status);
        $this->assertSame('offline', $offline->fresh()->status);
        $this->assertNotNull($online->fresh()->last_checked_at);

        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $online->id)->count());
        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $offline->id)->count());

        // Pengecekan kedua dengan hasil sama tidak boleh menambah log.
        $this->mock(DeviceStatusChecker::class, function ($mock) use ($results) {
            $mock->shouldReceive('checkMany')->once()->andReturn($results);
        });

        $this->artisan('finger:check')->assertExitCode(0);

        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $online->id)->count());
        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $offline->id)->count());
        $this->assertSame(2, FingerAccessLog::count());
    }

    public function test_finger_check_mencatat_transisi_status(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $device = $this->makeDevice(['status' => 'online']);

        $this->mock(DeviceStatusChecker::class, function ($mock) {
            $mock->shouldReceive('checkMany')->once()->andReturn(['192.168.202.23:4370' => false]);
        });

        $this->artisan('finger:check')->assertExitCode(0);

        $this->assertSame('offline', $device->fresh()->status);
        $this->assertDatabaseHas('finger_access_logs', [
            'finger_access_id' => $device->id,
            'status' => 'offline',
        ]);
    }

    public function test_finger_check_jumlah_query_tidak_tumbuh_per_perangkat(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $hits = ['finger_accesses' => 0, 'finger_access_logs' => 0];
        $recording = false;

        DB::listen(function ($query) use (&$hits, &$recording) {
            if (! $recording) {
                return;
            }

            foreach (array_keys($hits) as $table) {
                if (str_contains($query->sql, $table)) {
                    $hits[$table]++;
                }
            }
        });

        // Ukur query hanya pada saat command berjalan.
        $measure = function () use (&$hits, &$recording) {
            $hits = ['finger_accesses' => 0, 'finger_access_logs' => 0];
            $recording = true;

            $this->artisan('finger:check')->assertExitCode(0);

            $recording = false;

            return $hits;
        };

        // Semua perangkat offline, status awal unknown, belum ada log.
        $this->mock(DeviceStatusChecker::class, function ($mock) {
            $mock->shouldReceive('checkMany')->andReturnUsing(function (array $targets) {
                $results = [];

                foreach ($targets as $target) {
                    $key = DeviceStatusChecker::targetKey((string) $target['ip_address'], (int) $target['port']);
                    $results[$key] = false;
                }

                return $results;
            });
        });

        foreach ([1, 2] as $index) {
            $this->makeDevice([
                'kode_ruangan' => 'R.'.$index,
                'ip_address' => '192.168.203.'.$index,
            ]);
        }

        $small = $measure();

        foreach ([3, 4, 5, 6, 7, 8] as $index) {
            $this->makeDevice([
                'kode_ruangan' => 'R.'.$index,
                'ip_address' => '192.168.203.'.$index,
            ]);
        }

        $large = $measure();

        $message = sprintf(
            'N=2: accesses=%d, logs=%d. N=8: accesses=%d, logs=%d.',
            $small['finger_accesses'],
            $small['finger_access_logs'],
            $large['finger_accesses'],
            $large['finger_access_logs']
        );

        $this->assertSame($small['finger_accesses'], $large['finger_accesses'], 'Jumlah query finger_accesses harus konstan. '.$message);
        $this->assertSame($small['finger_access_logs'], $large['finger_access_logs'], 'Jumlah query finger_access_logs harus konstan. '.$message);

        // Batas atas sengaja longgar. Yang penting adalah jumlahnya konstan.
        // Angka ini hanya jaring pengaman agar satu siklus tidak menjadi mahal.
        $this->assertLessThanOrEqual(6, $large['finger_accesses'] + $large['finger_access_logs'], 'Jumlah query melebihi batas wajar. '.$message);
    }

    public function test_finger_import_membuat_lalu_memperbarui_tanpa_duplikat(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'devices').'.csv';

        file_put_contents($file, implode("\n", [
            'Unit, Kode Ruangan, Nama Ruangan, IP Address',
            'GBB Penicillin, R.140, Printed Material Storage, 192.168.202.23',
            'GBB Penicillin, R.135A, Vacant, ',
            '',
        ])."\n");

        try {
            $this->artisan('finger:import', ['file' => $file])->assertExitCode(0);

            $this->assertSame(1, FingerAccess::count());
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'port' => 4370,
                'kode_ruangan' => 'R.140',
                'status' => 'unknown',
            ]);

            // Import ulang dengan baris yang diperbarui.
            file_put_contents($file, implode("\n", [
                'unit,kode,nama,ip',
                'GBB Penicillin,R.141,Ruang Baru,192.168.202.23',
            ])."\n");

            $this->artisan('finger:import', ['file' => $file])->assertExitCode(0);

            $this->assertSame(1, FingerAccess::count());
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'kode_ruangan' => 'R.141',
                'nama_ruangan' => 'Ruang Baru',
            ]);
        } finally {
            @unlink($file);
        }
    }

    public function test_finger_import_mendukung_kolom_port_opsional_dan_upsert_per_ip_port(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'devices').'.csv';

        file_put_contents($file, implode("\n", [
            'unit,kode_ruangan,nama_ruangan,ip_address,port',
            'GBB Penicillin,R.140,Finger Utama,192.168.202.23,4370',
            'GBB Penicillin,R.141,Server HTTP,192.168.202.23,8080',
            'GBB Penicillin,R.142,Finger Default,192.168.202.24,',
            'GBB Penicillin,R.143,Port Tidak Valid,192.168.202.25,abc',
            'GBB Penicillin,R.144,Port Di Luar Batas,192.168.202.26,70000',
        ])."\n");

        try {
            $this->artisan('finger:import', ['file' => $file])->assertExitCode(0);

            $this->assertSame(3, FingerAccess::count());
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'port' => 4370,
                'kode_ruangan' => 'R.140',
            ]);
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'port' => 8080,
                'kode_ruangan' => 'R.141',
            ]);
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.24',
                'port' => 4370,
                'kode_ruangan' => 'R.142',
            ]);

            file_put_contents($file, implode("\n", [
                'unit,kode_ruangan,nama_ruangan,ip_address,port',
                'GBB Penicillin,R.141,Server API,192.168.202.23,8080',
            ])."\n");

            $this->artisan('finger:import', ['file' => $file])->assertExitCode(0);

            $this->assertSame(3, FingerAccess::count());
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'port' => 8080,
                'nama_ruangan' => 'Server API',
            ]);
            $this->assertDatabaseHas('finger_accesses', [
                'ip_address' => '192.168.202.23',
                'port' => 4370,
                'nama_ruangan' => 'Finger Utama',
            ]);
        } finally {
            @unlink($file);
        }
    }

    public function test_uptime_menghitung_setengah_online_setengah_offline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));

        $device = $this->makeDevice();

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'online',
            'checked_at' => now()->subHours(24),
        ]);

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'offline',
            'checked_at' => now()->subHours(12),
        ]);

        $percentages = app(DeviceUptime::class)->percentages(collect([$device]), 24);

        $this->assertSame(50, $percentages[$device->id]);

        $withoutLogs = $this->makeDevice(['ip_address' => '192.168.202.99']);
        $percentages = app(DeviceUptime::class)->percentages(collect([$withoutLogs]), 24);

        $this->assertNull($percentages[$withoutLogs->id]);
    }
}
