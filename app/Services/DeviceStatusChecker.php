<?php

namespace App\Services;

/**
 * Pengecek status perangkat finger access.
 *
 * Metode default adalah TCP connect ke port 4370 (port standar perangkat
 * ZKTeco). Banyak perangkat dicek sekaligus secara paralel memakai
 * non-blocking socket + stream_select supaya 60 perangkat tetap cepat.
 * Metode ping disediakan sebagai fallback lewat FINGER_CHECK_METHOD=ping.
 */
class DeviceStatusChecker
{
    public static function targetKey(string $ip, int $port): string
    {
        $ip = trim($ip);

        if (str_contains($ip, ':')) {
            return "[{$ip}]:{$port}";
        }

        return "{$ip}:{$port}";
    }

    /**
     * Cek banyak target pemantauan sekaligus.
     *
     * @param  array<int, array{ip_address: string|null, port?: int|null}>  $targets
     * @return array<string, bool> contoh: ['192.168.202.23:4370' => true]
     */
    public function checkMany(array $targets): array
    {
        $normalized = [];

        foreach ($targets as $target) {
            $ip = is_string($target['ip_address'] ?? null) ? trim($target['ip_address']) : '';

            if ($ip === '') {
                continue;
            }

            $rawPort = $target['port'] ?? null;
            $port = (is_numeric($rawPort) && (int) $rawPort > 0) ? (int) $rawPort : $this->port();
            $key = self::targetKey($ip, $port);

            $normalized[$key] = [
                'ip_address' => $ip,
                'port' => $port,
            ];
        }

        if ($normalized === []) {
            return [];
        }

        if ($this->method() === 'ping') {
            $pingCache = [];
            $results = [];

            foreach ($normalized as $key => $target) {
                $ip = $target['ip_address'];
                $pingCache[$ip] ??= $this->checkByPing($ip);
                $results[$key] = $pingCache[$ip];
            }

            return $results;
        }

        return $this->checkManyByTcp($normalized);
    }

    /**
     * Cek satu target pemantauan.
     */
    public function check(string $ip, ?int $port = null): bool
    {
        $ip = trim($ip);

        if ($ip === '') {
            return false;
        }

        $resolvedPort = ($port !== null && $port > 0) ? $port : $this->port();
        $key = self::targetKey($ip, $resolvedPort);

        return $this->checkMany([['ip_address' => $ip, 'port' => $resolvedPort]])[$key] ?? false;
    }

    protected function method(): string
    {
        return strtolower((string) config('finger.method', 'tcp'));
    }

    protected function port(): int
    {
        return (int) config('finger.port', 4370);
    }

    protected function timeout(): float
    {
        return max(0.1, (float) config('finger.timeout', 2.0));
    }

    /**
     * Buka semua koneksi TCP secara asynchronous, lalu tunggu sampai
     * deadline batch. Socket yang menjadi writable dianggap online.
     *
     * @param  array<string, array{ip_address: string, port: int}>  $targets
     * @return array<string, bool>
     */
    private function checkManyByTcp(array $targets): array
    {
        $timeout = $this->timeout();
        $deadline = microtime(true) + $timeout;

        $results = array_fill_keys(array_keys($targets), false);
        $sockets = [];

        try {
            foreach ($targets as $key => $target) {
                $errno = 0;
                $errstr = '';

                $socket = @stream_socket_client(
                    "tcp://{$key}",
                    $errno,
                    $errstr,
                    $timeout,
                    STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT
                );

                if ($socket === false) {
                    continue;
                }

                @stream_set_blocking($socket, false);
                $sockets[$key] = $socket;
            }

            while ($sockets !== [] && ($remaining = $deadline - microtime(true)) > 0) {
                $read = null;
                $write = array_values($sockets);
                $except = null;

                $seconds = (int) floor($remaining);
                $microseconds = (int) round(($remaining - $seconds) * 1_000_000);

                $ready = @stream_select($read, $write, $except, $seconds, $microseconds);

                if ($ready === false) {
                    break;
                }

                if ($ready === 0) {
                    continue;
                }

                foreach ($write as $socket) {
                    $key = array_search($socket, $sockets, true);

                    if ($key === false) {
                        continue;
                    }

                    // Socket writable = handshake TCP berhasil.
                    $results[$key] = @stream_socket_get_name($socket, true) !== false;

                    @fclose($socket);
                    unset($sockets[$key]);
                }
            }
        } catch (\Throwable $e) {
            // Jangan biarkan warning/exception socket menghentikan batch.
        } finally {
            // Socket yang masih pending saat deadline tetap harus ditutup.
            foreach ($sockets as $socket) {
                @fclose($socket);
            }
        }

        return $results;
    }

    /**
     * Fallback ICMP ping, OS-aware dan dibungkus escapeshellarg.
     */
    protected function checkByPing(string $ip): bool
    {
        $host = escapeshellarg($ip);
        $isWindows = strtoupper(substr(PHP_OS_FAMILY, 0, 3)) === 'WIN';

        $command = $isWindows
            ? "ping -n 1 -w 1000 {$host}"
            : "ping -c 1 -W 1 {$host}";

        $output = [];
        $resultCode = 1;

        @exec($command, $output, $resultCode);

        return $resultCode === 0;
    }
}
