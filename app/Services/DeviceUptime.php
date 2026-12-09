<?php

namespace App\Services;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Hitung persentase uptime perangkat dari riwayat transisi status.
 *
 * Semua log dimuat dengan SATU query, lalu dikelompokkan di PHP supaya
 * endpoint dashboard tidak kena N+1.
 */
class DeviceUptime
{
    /**
     * @param  Collection<int, FingerAccess>  $devices
     * @return array<int, int|null> persentase (0-100) per device id, null bila belum ada log
     */
    public function percentages(Collection $devices, int $hours = 24): array
    {
        if ($devices->isEmpty()) {
            return [];
        }

        $hours = max(1, $hours);

        $now = now();
        $windowStart = $now->copy()->subHours($hours);

        $logs = FingerAccessLog::query()
            ->whereIn('finger_access_id', $devices->pluck('id'))
            ->where('checked_at', '>=', $windowStart)
            ->orderBy('checked_at')
            ->orderBy('id')
            ->get(['finger_access_id', 'status', 'checked_at'])
            ->groupBy('finger_access_id');

        // Status di awal jendela bisa berasal dari log sebelum jendela.
        // Log hanya ditulis saat status berubah, jadi perangkat yang stabil
        // tidak punya log di dalam jendela. Ambil log terakhir sebelum jendela.
        $carryOver = $this->latestBefore($devices, $windowStart);

        $nowTs = $now->getTimestamp();
        $startTs = $windowStart->getTimestamp();
        $totalSeconds = $nowTs - $startTs;

        $results = [];

        foreach ($devices as $device) {
            $deviceLogs = $this->deviceLogs(
                $logs->get($device->getKey()),
                $carryOver->get($device->getKey())
            );

            if ($deviceLogs->isEmpty() || $totalSeconds <= 0) {
                $results[$device->getKey()] = null;

                continue;
            }

            $onlineSeconds = 0;
            $cursor = $startTs;
            $lastIndex = $deviceLogs->count() - 1;

            foreach ($deviceLogs as $index => $log) {
                $nextTs = $index === $lastIndex
                    ? $nowTs
                    : min($deviceLogs[$index + 1]->checked_at->getTimestamp(), $nowTs);

                $segmentEnd = max($cursor, min($nextTs, $nowTs));

                if ($log->status === 'online') {
                    $onlineSeconds += $segmentEnd - $cursor;
                }

                $cursor = $segmentEnd;
            }

            $percent = $totalSeconds > 0
                ? (int) round($onlineSeconds / $totalSeconds * 100)
                : 0;

            $results[$device->getKey()] = max(0, min(100, $percent));
        }

        return $results;
    }

    /**
     * Hitung persentase uptime per hari untuk tiap perangkat.
     *
     * Hasil berisi tepat $days entri per perangkat, urut lama ke baru.
     * Nilai null berarti belum ada log yang menutupi hari itu.
     *
     * @param  Collection<int, FingerAccess>  $devices
     * @return array<int, array<string, int|null>> [deviceId => ['YYYY-MM-DD' => persen|null]]
     */
    public function dailyPercentages(Collection $devices, int $days = 7): array
    {
        if ($devices->isEmpty()) {
            return [];
        }

        $days = max(1, $days);

        $now = now();
        $nowTs = $now->getTimestamp();
        $windowStart = $now->copy()->startOfDay()->subDays($days - 1);

        // Batas tiap hari, urut lama ke baru.
        // Hari berjalan berakhir di now(), bukan di 23:59.
        $dayRanges = [];

        for ($index = 0; $index < $days; $index++) {
            $dayStart = $windowStart->copy()->addDays($index);
            $dayRanges[$dayStart->format('Y-m-d')] = [
                $dayStart->getTimestamp(),
                min($dayStart->copy()->endOfDay()->getTimestamp(), $nowTs),
            ];
        }

        $emptyHistory = array_fill_keys(array_keys($dayRanges), null);

        $logs = FingerAccessLog::query()
            ->whereIn('finger_access_id', $devices->pluck('id'))
            ->where('checked_at', '>=', $windowStart)
            ->orderBy('checked_at')
            ->orderBy('id')
            ->get(['finger_access_id', 'status', 'checked_at'])
            ->groupBy('finger_access_id');

        $carryOver = $this->latestBefore($devices, $windowStart);

        $results = [];

        foreach ($devices as $device) {
            $inWindow = $logs->get($device->getKey())?->values();
            $carry = $carryOver->get($device->getKey());

            $deviceLogs = $this->deviceLogs($inWindow, $carry);

            if ($deviceLogs->isEmpty()) {
                $results[$device->getKey()] = $emptyHistory;

                continue;
            }

            // Status baru diketahui mulai log pertama di dalam jendela.
            // Bila ada log sebelum jendela, status sudah diketahui sejak awal jendela.
            $coveredTs = $carry !== null
                ? $windowStart->getTimestamp()
                : min($deviceLogs->first()->checked_at->getTimestamp(), $nowTs);

            // Bangun segmen status perangkat sekali, lalu potong ke batas hari.
            $segments = [];
            $lastIndex = $deviceLogs->count() - 1;
            $cursor = $coveredTs;

            foreach ($deviceLogs as $index => $log) {
                $logTs = $log->checked_at->getTimestamp();
                $nextTs = $index === $lastIndex
                    ? $nowTs
                    : min($deviceLogs[$index + 1]->checked_at->getTimestamp(), $nowTs);

                $segmentStart = max($cursor, $logTs);
                $segmentEnd = max($segmentStart, $nextTs);

                if ($segmentEnd > $segmentStart) {
                    $segments[] = [$segmentStart, $segmentEnd, $log->status === 'online'];
                }

                $cursor = $segmentEnd;

                if ($cursor >= $nowTs) {
                    break;
                }
            }

            $history = [];

            foreach ($dayRanges as $date => [$dayStartTs, $dayEndTs]) {
                $dayStartTs = max($dayStartTs, $coveredTs);
                $totalSeconds = $dayEndTs - $dayStartTs;

                if ($totalSeconds <= 0) {
                    $history[$date] = null;

                    continue;
                }

                $onlineSeconds = 0;

                foreach ($segments as [$segmentStart, $segmentEnd, $isOnline]) {
                    if (! $isOnline) {
                        continue;
                    }

                    $overlap = min($segmentEnd, $dayEndTs) - max($segmentStart, $dayStartTs);

                    if ($overlap > 0) {
                        $onlineSeconds += $overlap;
                    }
                }

                $percent = (int) round($onlineSeconds / $totalSeconds * 100);

                $history[$date] = max(0, min(100, $percent));
            }

            $results[$device->getKey()] = $history;
        }

        return $results;
    }

    /**
     * Ambil log terakhir tiap perangkat yang lebih tua dari batas waktu.
     *
     * Log ini menentukan status perangkat di awal jendela.
     *
     * @param  Collection<int, FingerAccess>  $devices
     * @return Collection<int, FingerAccessLog>
     */
    private function latestBefore(Collection $devices, Carbon $before): Collection
    {
        return FingerAccessLog::query()
            ->whereIn('finger_access_id', $devices->pluck('id'))
            ->where('checked_at', '<', $before)
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->get(['finger_access_id', 'status', 'checked_at'])
            ->unique('finger_access_id')
            ->keyBy('finger_access_id');
    }

    /**
     * Gabungkan log sebelum jendela dengan log di dalam jendela.
     *
     * @param  Collection<int, FingerAccessLog>|null  $inWindow
     * @return Collection<int, FingerAccessLog>
     */
    private function deviceLogs(?Collection $inWindow, ?FingerAccessLog $carry): Collection
    {
        $logs = collect();

        if ($carry !== null) {
            $logs->push($carry);
        }

        if ($inWindow !== null && $inWindow->isNotEmpty()) {
            $logs = $logs->concat($inWindow)->values();
        }

        return $logs;
    }
}
