<?php

namespace Tests\Feature;

use App\Services\DeviceStatusChecker;
use Tests\TestCase;

class DeviceStatusCheckerTest extends TestCase
{
    public function test_check_many_tcp_membedakan_port_terbuka_dan_tertutup_pada_ip_yang_sama_secara_paralel(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, "Gagal membuka socket uji: {$errstr}");

        $openPort = $this->extractPort((string) stream_socket_get_name($server, false));
        $closedPort = $this->allocateClosedPort();

        try {
            config()->set('finger.method', 'tcp');
            config()->set('finger.timeout', 2.0);

            $results = (new DeviceStatusChecker)->checkMany([
                ['ip_address' => '127.0.0.1', 'port' => $openPort],
                ['ip_address' => '127.0.0.1', 'port' => $closedPort],
            ]);

            $this->assertSame(true, $results["127.0.0.1:{$openPort}"] ?? null);
            $this->assertSame(false, $results["127.0.0.1:{$closedPort}"] ?? null);
        } finally {
            @fclose($server);
        }
    }

    public function test_check_many_mode_ping_mengecek_ip_sekali_dan_memetakan_ke_semua_port(): void
    {
        config()->set('finger.method', 'ping');

        $checker = new class extends DeviceStatusChecker
        {
            /** @var array<int, string> */
            public array $pingedIps = [];

            protected function checkByPing(string $ip): bool
            {
                $this->pingedIps[] = $ip;

                return $ip === '192.168.202.23';
            }
        };

        $results = $checker->checkMany([
            ['ip_address' => '192.168.202.23', 'port' => 4370],
            ['ip_address' => '192.168.202.23', 'port' => 8080],
            ['ip_address' => '192.168.202.24', 'port' => 4370],
        ]);

        $this->assertSame([
            '192.168.202.23:4370' => true,
            '192.168.202.23:8080' => true,
            '192.168.202.24:4370' => false,
        ], $results);

        $this->assertSame(['192.168.202.23', '192.168.202.24'], $checker->pingedIps);
    }

    public function test_check_satu_target_memakai_port_yang_diberikan(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, "Gagal membuka socket uji: {$errstr}");

        $openPort = $this->extractPort((string) stream_socket_get_name($server, false));
        $closedPort = $this->allocateClosedPort();

        try {
            config()->set('finger.method', 'tcp');
            config()->set('finger.timeout', 2.0);

            $checker = new DeviceStatusChecker;

            $this->assertTrue($checker->check('127.0.0.1', $openPort));
            $this->assertFalse($checker->check('127.0.0.1', $closedPort));
        } finally {
            @fclose($server);
        }
    }

    private function allocateClosedPort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($socket, "Gagal membuka socket sementara: {$errstr}");

        $port = $this->extractPort((string) stream_socket_get_name($socket, false));
        @fclose($socket);

        return $port;
    }

    private function extractPort(string $address): int
    {
        $parts = explode(':', $address);

        return (int) end($parts);
    }
}
