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
    /**
     * Cek banyak IP sekaligus.
     *
     * @param  array<int, string|null>  $ips
     * @return array<string, bool> contoh: ['192.168.202.23' => true]
     */
    public function checkMany(array $ips): array
    {
        $ips = array_values(array_unique(array_filter(
            array_map(static fn ($ip) => is_string($ip) ? trim($ip) : '', $ips),
            static fn (string $ip) => $ip !== ''
        )));

        if ($ips === []) {
            return [];
        }

        if ($this->method() === 'ping') {
            $results = [];

            foreach ($ips as $ip) {
                $results[$ip] = $this->checkByPing($ip);
            }

            return $results;
        }

        return $this->checkManyByTcp($ips);
    }

    /**
     * Cek satu IP.
     */
    public function check(string $ip): bool
    {
        $ip = trim($ip);

        if ($ip === '') {
            return false;
        }

        return $this->checkMany([$ip])[$ip] ?? false;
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
     * @param  array<int, string>  $ips
     * @return array<string, bool>
     */
    private function checkManyByTcp(array $ips): array
    {
        $port = $this->port();
        $timeout = $this->timeout();
        $deadline = microtime(true) + $timeout;

        $results = array_fill_keys($ips, false);
        $sockets = [];

        try {
            foreach ($ips as $ip) {
                $errno = 0;
                $errstr = '';

                $socket = @stream_socket_client(
                    "tcp://{$ip}:{$port}",
                    $errno,
                    $errstr,
                    $timeout,
                    STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT
                );

                if ($socket === false) {
                    continue;
                }

                @stream_set_blocking($socket, false);
                $sockets[$ip] = $socket;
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
                    $ip = array_search($socket, $sockets, true);

                    if ($ip === false) {
                        continue;
                    }

                    // Socket writable = handshake TCP berhasil.
                    $results[$ip] = @stream_socket_get_name($socket, true) !== false;

                    @fclose($socket);
                    unset($sockets[$ip]);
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
    private function checkByPing(string $ip): bool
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
