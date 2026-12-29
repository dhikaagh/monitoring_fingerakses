<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use App\Services\DeviceStatusChecker;
use App\Services\DeviceUptime;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TargetPortTest extends TestCase
{
    use RefreshDatabase;

    public function test_target_baru_mendapat_port_default_4370_sebagai_integer(): void
    {
        $device = FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'status' => 'unknown',
        ]);

        $this->assertSame(4370, $device->port);
        $this->assertIsInt($device->port);
        $this->assertDatabaseHas('finger_accesses', [
            'id' => $device->id,
            'port' => 4370,
        ]);

        $custom = FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => 'SERVER',
            'ip_address' => '192.168.202.24',
            'port' => '8080',
            'status' => 'unknown',
        ]);

        $this->assertSame(8080, $custom->fresh()->port);
        $this->assertIsInt($custom->fresh()->port);
    }

    public function test_migrasi_mengisi_port_4370_pada_baris_lama_tanpa_menghapus_log(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);

        $deviceId = DB::table('finger_accesses')->insertGetId([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
            'ip_address' => '192.168.202.23',
            'status' => 'online',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $logId = DB::table('finger_access_logs')->insertGetId([
            'finger_access_id' => $deviceId,
            'status' => 'online',
            'checked_at' => now(),
        ]);

        $this->artisan('migrate')->assertExitCode(0);

        $row = DB::table('finger_accesses')->where('id', $deviceId)->first();

        $this->assertNotNull($row);
        $this->assertSame(4370, (int) $row->port);
        $this->assertDatabaseHas('finger_access_logs', [
            'id' => $logId,
            'finger_access_id' => $deviceId,
            'status' => 'online',
        ]);
    }

    public function test_constraint_unik_mengizinkan_ip_sama_dengan_port_berbeda_dan_menolak_duplikat(): void
    {
        FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'FINGER',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
            'status' => 'unknown',
        ]);

        FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => 'HTTP',
            'ip_address' => '192.168.202.23',
            'port' => 8080,
            'status' => 'unknown',
        ]);

        $this->assertSame(2, FingerAccess::count());

        $this->expectException(QueryException::class);

        FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.142',
            'nama_ruangan' => 'DUPLIKAT',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
            'status' => 'unknown',
        ]);
    }

    public function test_finger_check_memisahkan_status_log_dan_uptime_untuk_ip_sama_dengan_port_berbeda(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $target4370 = FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.140',
            'nama_ruangan' => 'FINGER',
            'ip_address' => '192.168.202.23',
            'port' => 4370,
            'status' => 'unknown',
        ]);

        $target8080 = FingerAccess::create([
            'unit' => 'GBB Penicillin',
            'kode_ruangan' => 'R.141',
            'nama_ruangan' => 'HTTP',
            'ip_address' => '192.168.202.23',
            'port' => 8080,
            'status' => 'unknown',
        ]);

        $this->mock(DeviceStatusChecker::class, function ($mock) {
            $mock->shouldReceive('checkMany')
                ->once()
                ->withArgs(function (array $targets): bool {
                    return count($targets) === 2
                        && $targets[0] === ['ip_address' => '192.168.202.23', 'port' => 4370]
                        && $targets[1] === ['ip_address' => '192.168.202.23', 'port' => 8080];
                })
                ->andReturn([
                    '192.168.202.23:4370' => true,
                    '192.168.202.23:8080' => false,
                ]);
        });

        $this->artisan('finger:check')->assertExitCode(0);

        $this->assertSame('online', $target4370->fresh()->status);
        $this->assertSame('offline', $target8080->fresh()->status);

        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $target4370->id)->where('status', 'online')->count());
        $this->assertSame(1, FingerAccessLog::where('finger_access_id', $target8080->id)->where('status', 'offline')->count());

        $this->travelTo(Carbon::parse('2026-12-01 22:00:00'));

        $percentages = app(DeviceUptime::class)->percentages(collect([$target4370, $target8080]), 12);

        $this->assertSame(100, $percentages[$target4370->id]);
        $this->assertSame(0, $percentages[$target8080->id]);
    }
}
