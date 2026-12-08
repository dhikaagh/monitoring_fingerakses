<?php

namespace App\Services;

use App\Models\FingerAccess;
use App\Models\FingerAccessLog;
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

        $nowTs = $now->getTimestamp();
        $startTs = $windowStart->getTimestamp();
        $totalSeconds = $nowTs - $startTs;

        $results = [];

        foreach ($devices as $device) {
            $deviceLogs = $logs->get($device->getKey());

            if ($deviceLogs === null || $deviceLogs->isEmpty() || $totalSeconds <= 0) {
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
}
