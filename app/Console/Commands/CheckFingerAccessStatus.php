<?php

namespace App\Console\Commands;

use App\Models\FingerAccess;
use App\Services\DeviceStatusChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckFingerAccessStatus extends Command
{
    protected $signature = 'finger:check';

    protected $description = 'Cek status online/offline semua perangkat finger access';

    public function handle(DeviceStatusChecker $checker): int
    {
        // Cegah scheduler dan worker docker berjalan bersamaan.
        $lock = Cache::lock('finger:check', 120);

        if (! $lock->get()) {
            if (! $this->output->isQuiet()) {
                $this->line('Pengecekan lain masih berjalan, dilewati.');
            }

            return self::SUCCESS;
        }

        try {
            $devices = FingerAccess::query()
                ->whereNotNull('ip_address')
                ->where('ip_address', '<>', '')
                ->get();

            if ($devices->isEmpty()) {
                if (! $this->output->isQuiet()) {
                    $this->warn('Belum ada perangkat dengan IP address.');
                }

                return self::SUCCESS;
            }

            $results = $checker->checkMany($devices->pluck('ip_address')->all());

            $online = 0;
            $offline = 0;
            $transitions = 0;
            $checkedAt = now();

            foreach ($devices as $device) {
                $isOnline = $results[$device->ip_address] ?? false;
                $newStatus = $isOnline ? 'online' : 'offline';

                $latestLog = $device->logs()
                    ->orderByDesc('checked_at')
                    ->orderByDesc('id')
                    ->first();

                $previousStatus = $latestLog?->status ?? $device->status;

                $device->update([
                    'status' => $newStatus,
                    'last_checked_at' => $checkedAt,
                ]);

                // Log hanya ditulis saat status berubah atau saat pengamatan pertama.
                if ($latestLog === null || $previousStatus !== $newStatus) {
                    $device->logs()->create([
                        'status' => $newStatus,
                        'checked_at' => $checkedAt,
                    ]);

                    $transitions++;
                }

                if ($isOnline) {
                    $online++;
                } else {
                    $offline++;
                }

                if (! $this->output->isQuiet()) {
                    $this->line(sprintf(
                        '%s (%s) -> %s',
                        $device->kode_ruangan,
                        $device->ip_address,
                        strtoupper($newStatus)
                    ));
                }
            }

            if (! $this->output->isQuiet()) {
                $this->info(sprintf(
                    'Selesai. Total %d perangkat, online %d, offline %d, transisi %d.',
                    $devices->count(),
                    $online,
                    $offline,
                    $transitions
                ));
            }

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
