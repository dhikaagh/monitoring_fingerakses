<?php

namespace App\Console\Commands;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use App\Services\DeviceStatusChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

            $targets = $devices->map(static fn (FingerAccess $device) => [
                'ip_address' => $device->ip_address,
                'port' => $device->port,
            ])->all();

            $results = $checker->checkMany($targets);

            $deviceIds = $devices->modelKeys();

            // Ambil log terakhir tiap perangkat dengan SATU query.
            // Subquery max(id) membatasi hasil jadi satu baris per perangkat.
            // Syaratnya: id dan waktu naik bersama. Command ini menulis
            // checked_at = now(), jadi syarat itu selalu terpenuhi.
            $latestLogs = FingerAccessLog::query()
                ->whereIn('id', function ($query) use ($deviceIds) {
                    $query->from('finger_access_logs')
                        ->whereIn('finger_access_id', $deviceIds)
                        ->groupBy('finger_access_id')
                        ->selectRaw('max(id)');
                })
                ->get(['finger_access_id', 'status', 'checked_at'])
                ->keyBy('finger_access_id');

            $online = 0;
            $offline = 0;
            $transitions = 0;
            $checkedAt = now();

            $deviceRows = [];
            $logRows = [];
            $lines = [];

            foreach ($devices as $device) {
                $targetKey = DeviceStatusChecker::targetKey((string) $device->ip_address, (int) $device->port);
                $isOnline = $results[$targetKey] ?? false;
                $newStatus = $isOnline ? 'online' : 'offline';

                $latestLog = $latestLogs->get($device->getKey());

                $previousStatus = $latestLog?->status ?? $device->status;

                $deviceRows[] = [
                    'id' => $device->getKey(),
                    'status' => $newStatus,
                ];

                // Log hanya ditulis saat status berubah atau saat pengamatan pertama.
                if ($latestLog === null || $previousStatus !== $newStatus) {
                    $logRows[] = [
                        'finger_access_id' => $device->getKey(),
                        'status' => $newStatus,
                        'checked_at' => $checkedAt,
                    ];

                    $transitions++;
                }

                if ($isOnline) {
                    $online++;
                } else {
                    $offline++;
                }

                if (! $this->output->isQuiet()) {
                    $lines[] = sprintf(
                        '%s (%s) -> %s',
                        $device->kode_ruangan,
                        $targetKey,
                        strtoupper($newStatus)
                    );
                }
            }

            // Pakai satu update untuk semua perangkat.
            // Pakai ekspresi CASE karena status berbeda per perangkat.
            // Hanya baris lama yang diubah, jadi upsert tidak perlu.
            // Kirim updated_at karena model memakai timestamps.
            $statusCases = [];
            $bindings = [];

            foreach ($deviceRows as $row) {
                $statusCases[] = 'when ? then ?';
                $bindings[] = $row['id'];
                $bindings[] = $row['status'];
            }

            $bindings[] = $checkedAt;
            $bindings[] = $checkedAt;
            $bindings = array_merge($bindings, $deviceIds);

            // Ambil nama tabel dari model, lalu tambahkan prefix koneksi.
            // DB::update() menerima string mentah, jadi prefix tidak ditambahkan otomatis.
            $accessTable = DB::connection()->getTablePrefix().(new FingerAccess)->getTable();

            $sql = 'update '.$accessTable.' set status = case id '.implode(' ', $statusCases).' end, '
                .'last_checked_at = ?, updated_at = ? where id in ('
                .implode(', ', array_fill(0, count($deviceRows), '?')).')';

            // Pakai satu transaksi. Status dan log harus berubah bersama.
            // Kalau insert log gagal, status jangan terlanjur maju.
            DB::transaction(function () use ($sql, $bindings, $logRows) {
                DB::update($sql, $bindings);

                // Model log tidak memakai timestamps, jadi kirim kolom ini saja.
                if ($logRows !== []) {
                    FingerAccessLog::insert($logRows);
                }
            });

            foreach ($lines as $line) {
                $this->line($line);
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
