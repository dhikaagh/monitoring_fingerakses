<?php

namespace Tests\Feature;

use App\Models\FingerAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StreamTest extends TestCase
{
    use RefreshDatabase;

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

    private function firstDataLine(string $body): ?string
    {
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            if (str_starts_with($line, 'data: ')) {
                return substr($line, strlen('data: '));
            }
        }

        return null;
    }

    public function test_stream_mengirim_event_status_lalu_close(): void
    {
        $this->loginAsAdmin();

        $this->makeDevice(['status' => 'online', 'last_checked_at' => now()]);

        // Nilai 0 membuat stream hanya mengirim satu event, agar test deterministik.
        config(['finger.stream_seconds' => 0]);

        $response = $this->get('/finger-access/stream');

        $response->assertOk();
        $this->assertStringContainsString('text/event-stream', $response->headers->get('Content-Type'));

        $body = $response->streamedContent();

        $this->assertStringContainsString('event: status', $body);
        $this->assertStringContainsString('event: close', $body);
    }

    public function test_payload_stream_sama_dengan_data_endpoint(): void
    {
        $this->loginAsAdmin();

        $this->travelTo(Carbon::parse('2026-12-01 10:22:31'));

        $this->makeDevice(['status' => 'online', 'last_checked_at' => now()]);
        $this->makeDevice([
            'kode_ruangan' => 'R.135A',
            'nama_ruangan' => 'VACANT',
            'ip_address' => '192.168.202.24',
            'port' => 8080,
            'status' => 'offline',
            'last_checked_at' => now(),
        ]);

        config(['finger.stream_seconds' => 0]);

        $streamed = $this->get('/finger-access/stream')->streamedContent();
        $dataLine = $this->firstDataLine($streamed);

        $this->assertNotNull($dataLine, 'Stream harus memuat baris data.');

        $payload = json_decode($dataLine, true);

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('summary', $payload);
        $this->assertArrayHasKey('units', $payload);
        $this->assertArrayHasKey('history_days', $payload);
        $this->assertSame(8080, $payload['units'][0]['devices'][0]['port']);
        $this->assertSame(4370, $payload['units'][0]['devices'][1]['port']);

        $expected = $this->get('/finger-access/data')->json();

        $this->assertSame($expected, $payload);
    }

    public function test_halaman_dashboard_memuat_url_stream(): void
    {
        $this->loginAsAdmin();

        $this->makeDevice();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('/finger-access/stream', false);
    }
}
