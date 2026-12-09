<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use App\Services\DeviceUptime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Log hanya ditulis saat status berubah. Jadi perangkat yang stabil tidak
 * punya log di dalam jendela uptime. Statusnya tetap harus dihitung dari
 * log terakhir sebelum jendela.
 */
class UptimeCarryOverTest extends TestCase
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

    public function test_uptime_24_jam_memakai_log_terakhir_sebelum_jendela(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $device = $this->makeDevice(['status' => 'online']);

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'online',
            'checked_at' => now()->subDays(10),
        ]);

        $percentages = app(DeviceUptime::class)->percentages(collect([$device]), 24);

        $this->assertSame(100, $percentages[$device->id]);
    }

    public function test_uptime_24_jam_menghitung_seratus_persen_bila_log_lama_offline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $device = $this->makeDevice(['status' => 'offline']);

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'offline',
            'checked_at' => now()->subDays(10),
        ]);

        $percentages = app(DeviceUptime::class)->percentages(collect([$device]), 24);

        $this->assertSame(0, $percentages[$device->id]);
    }

    public function test_riwayat_harian_memakai_log_terakhir_sebelum_jendela(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $device = $this->makeDevice(['status' => 'online']);

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'online',
            'checked_at' => now()->subDays(10),
        ]);

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7)[$device->id];

        $this->assertSame([
            '2026-12-03' => 100,
            '2026-12-04' => 100,
            '2026-12-05' => 100,
            '2026-12-06' => 100,
            '2026-12-07' => 100,
            '2026-12-08' => 100,
            '2026-12-09' => 100,
        ], $history);
    }

    public function test_riwayat_harian_menggabungkan_log_lama_dan_log_di_dalam_jendela(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $device = $this->makeDevice(['status' => 'offline']);

        // Offline selama 10 hari, lalu online sejak awal hari ini.
        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'offline',
            'checked_at' => now()->subDays(10),
        ]);

        FingerAccessLog::create([
            'finger_access_id' => $device->id,
            'status' => 'online',
            'checked_at' => now()->startOfDay(),
        ]);

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7)[$device->id];

        $this->assertSame(0, $history['2026-12-07']);
        $this->assertSame(0, $history['2026-12-08']);
        $this->assertSame(100, $history['2026-12-09']);
    }

    public function test_perangkat_tanpa_log_sama_sekali_tetap_null(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $device = $this->makeDevice();

        $uptime = app(DeviceUptime::class);

        $this->assertNull($uptime->percentages(collect([$device]), 24)[$device->id]);
        $this->assertSame(
            [null, null, null, null, null, null, null],
            array_values($uptime->dailyPercentages(collect([$device]), 7)[$device->id])
        );
    }
}
