<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use App\Services\DeviceUptime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UptimeHistoryTest extends TestCase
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

    private function makeLog(FingerAccess $device, Carbon $checkedAt, string $status): FingerAccessLog
    {
        return FingerAccessLog::create([
            'finger_access_id' => $device->getKey(),
            'status' => $status,
            'checked_at' => $checkedAt,
        ]);
    }

    public function test_dua_belas_jam_online_lalu_dua_belas_jam_offline_menghasilkan_lima_puluh_persen(): void
    {
        // Hari 2026-12-01 sudah selesai. Hari berjalan 2026-12-02.
        $this->travelTo(Carbon::parse('2026-12-02 06:00:00'));

        $device = $this->makeDevice();

        $this->makeLog($device, Carbon::parse('2026-12-01 00:00:00'), 'online');
        $this->makeLog($device, Carbon::parse('2026-12-01 12:00:00'), 'offline');

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7);

        $this->assertSame(50, $history[$device->id]['2026-12-01']);
    }

    public function test_jumlah_entri_dan_urutan_tanggal_benar(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $device = $this->makeDevice();
        $this->makeLog($device, Carbon::parse('2026-12-04 00:00:00'), 'online');

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7);

        $this->assertCount(7, $history[$device->id]);
        $this->assertSame(
            ['2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06', '2026-12-07', '2026-12-08'],
            array_keys($history[$device->id])
        );
    }

    public function test_perangkat_tanpa_log_semua_null(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $device = $this->makeDevice();

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7);

        $this->assertCount(7, $history[$device->id]);
        $this->assertSame([], array_filter(
            $history[$device->id],
            static fn ($percent) => $percent !== null
        ));
    }

    public function test_hari_berjalan_hanya_dihitung_sampai_sekarang(): void
    {
        // Enam jam berjalan. Tiga jam online, tiga jam offline.
        // Bila dihitung sampai 23:59, hasilnya akan 12 persen.
        $this->travelTo(Carbon::parse('2026-12-01 06:00:00'));

        $device = $this->makeDevice();

        $this->makeLog($device, Carbon::parse('2026-12-01 00:00:00'), 'online');
        $this->makeLog($device, Carbon::parse('2026-12-01 03:00:00'), 'offline');

        $history = app(DeviceUptime::class)->dailyPercentages(collect([$device]), 7);

        $this->assertSame(50, $history[$device->id]['2026-12-01']);
    }

    public function test_endpoint_data_memuat_history_days_dan_history(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $device = $this->makeDevice([
            'status' => 'online',
            'last_checked_at' => now(),
        ]);

        $this->makeLog($device, Carbon::parse('2026-12-07 00:00:00'), 'online');
        $this->makeLog($device, Carbon::parse('2026-12-07 12:00:00'), 'offline');

        $response = $this->getJson('/finger-access/data');

        $response->assertOk()
            ->assertJsonPath('history_days', 7)
            ->assertJsonCount(7, 'units.0.devices.0.history')
            ->assertJsonPath('units.0.devices.0.history.5.date', '2026-12-07')
            ->assertJsonPath('units.0.devices.0.history.5.label', '07/12')
            ->assertJsonPath('units.0.devices.0.history.5.percent', 50)
            // Jendela 24 jam mulai 07-12 10:00. Perangkat masih online sampai 12:00,
            // jadi uptime 2 dari 24 jam = 8 persen.
            ->assertJsonPath('units.0.devices.0.uptime_24h', 8);
    }

    public function test_halaman_index_merender_strip_batang_harian(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $device = $this->makeDevice([
            'status' => 'online',
            'last_checked_at' => now(),
        ]);

        $this->makeLog($device, Carbon::parse('2026-12-07 00:00:00'), 'online');
        $this->makeLog($device, Carbon::parse('2026-12-07 12:00:00'), 'offline');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('uptime-bars', false);
        $response->assertSee('title="07/12: 50%"', false);
    }
}
