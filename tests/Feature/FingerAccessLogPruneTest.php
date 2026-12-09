<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FingerAccessLogPruneTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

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

    private function makeLog(FingerAccess $device, Carbon $checkedAt, string $status = 'online'): FingerAccessLog
    {
        return FingerAccessLog::create([
            'finger_access_id' => $device->getKey(),
            'status' => $status,
            'checked_at' => $checkedAt,
        ]);
    }

    public function test_log_lama_terhapus_dan_log_baru_tetap_ada(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 30,
            'finger.uptime_hours' => 24,
        ]);

        $device = $this->makeDevice();

        $old = $this->makeLog($device, now()->subDays(40));
        $new = $this->makeLog($device, now()->subHours(2));

        $this->artisan('finger:prune-logs')->assertExitCode(0);

        $this->assertDatabaseMissing('finger_access_logs', ['id' => $old->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $new->getKey()]);
    }

    public function test_log_terakhir_tiap_perangkat_tetap_disimpan_walau_sudah_tua(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 30,
            'finger.uptime_hours' => 24,
        ]);

        $device = $this->makeDevice();
        $onlyLog = $this->makeLog($device, now()->subDays(90));

        $this->artisan('finger:prune-logs')->assertExitCode(0);

        $this->assertDatabaseHas('finger_access_logs', ['id' => $onlyLog->getKey()]);
    }

    public function test_pagar_retensi_mengikuti_jendela_uptime(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        // Retensi 1 hari lebih pendek dari jendela uptime 72 jam.
        // Pagar harus menaikkan retensi ke 3 hari.
        config([
            'finger.log_retention_days' => 1,
            'finger.uptime_hours' => 72,
            'finger.history_days' => 1,
        ]);

        $device = $this->makeDevice();
        $old = $this->makeLog($device, now()->subDays(5));
        $middle = $this->makeLog($device, now()->subDays(2));

        $this->artisan('finger:prune-logs')->assertExitCode(0);

        $this->assertDatabaseMissing('finger_access_logs', ['id' => $old->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $middle->getKey()]);
    }

    public function test_retensi_24_jam_tidak_menghapus_log_12_jam(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 1,
            'finger.uptime_hours' => 24,
        ]);

        $device = $this->makeDevice();
        $log = $this->makeLog($device, now()->subHours(12));

        $this->artisan('finger:prune-logs')->assertExitCode(0);

        $this->assertDatabaseHas('finger_access_logs', ['id' => $log->getKey()]);
    }

    public function test_dry_run_tidak_menghapus_baris(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 30,
            'finger.uptime_hours' => 24,
        ]);

        $device = $this->makeDevice();
        $old = $this->makeLog($device, now()->subDays(40));
        $older = $this->makeLog($device, now()->subDays(35));
        $new = $this->makeLog($device, now()->subHours(2));

        $this->artisan('finger:prune-logs', ['--dry-run' => true])
            ->expectsOutputToContain('2 baris')
            ->assertExitCode(0);

        $this->assertDatabaseHas('finger_access_logs', ['id' => $old->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $older->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $new->getKey()]);
    }

    public function test_jumlah_baris_terhapus_dilaporkan_dengan_benar(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 30,
            'finger.uptime_hours' => 24,
        ]);

        foreach ([1, 2, 3] as $index) {
            $device = $this->makeDevice([
                'kode_ruangan' => 'R.'.$index,
                'ip_address' => '192.168.202.'.(20 + $index),
            ]);

            // Dua log tua per perangkat. Log terakhir tetap disimpan.
            $this->makeLog($device, now()->subDays(60));
            $this->makeLog($device, now()->subDays(50));
        }

        $this->artisan('finger:prune-logs')
            ->expectsOutputToContain('3 baris')
            ->assertExitCode(0);

        // Tiap perangkat menyisakan satu log terakhir.
        $this->assertSame(3, FingerAccessLog::query()->count());
    }

    public function test_opsi_days_menimpa_konfigurasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        config([
            'finger.log_retention_days' => 30,
            'finger.uptime_hours' => 24,
            'finger.history_days' => 1,
        ]);

        $device = $this->makeDevice();
        $old = $this->makeLog($device, now()->subDays(10));
        $new = $this->makeLog($device, now()->subDays(2));

        $this->artisan('finger:prune-logs', ['--days' => 5])->assertExitCode(0);

        $this->assertDatabaseMissing('finger_access_logs', ['id' => $old->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $new->getKey()]);
    }

    public function test_pagar_retensi_mengikuti_riwayat_harian(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        // Retensi 1 hari lebih pendek dari riwayat harian 7 hari.
        // Pagar harus menaikkan retensi ke 7 hari.
        config([
            'finger.log_retention_days' => 1,
            'finger.uptime_hours' => 24,
            'finger.history_days' => 7,
        ]);

        $device = $this->makeDevice();
        $old = $this->makeLog($device, now()->subDays(10));
        $middle = $this->makeLog($device, now()->subDays(2));

        $this->artisan('finger:prune-logs')
            ->expectsOutputToContain('riwayat harian 7 hari')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('finger_access_logs', ['id' => $old->getKey()]);
        $this->assertDatabaseHas('finger_access_logs', ['id' => $middle->getKey()]);
    }
}
