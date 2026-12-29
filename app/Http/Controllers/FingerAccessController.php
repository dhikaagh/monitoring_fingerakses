<?php

namespace App\Http\Controllers;

use App\Models\FingerAccess;
use App\Services\DeviceUptime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FingerAccessController extends Controller
{
    public function __construct(private readonly DeviceUptime $uptime) {}

    public function index()
    {
        $devices = $this->devices();
        $payload = $this->buildPayload($devices);

        return view('finger-access.index', [
            'units' => $payload['units'],
            'summary' => $payload['summary'],
            'lastUpdated' => $payload['updated_at'],
            'unitNames' => array_map(static fn (array $unit) => $unit['name'], $payload['units']),
            'pollInterval' => (int) config('finger.interval', 10),
            // Batas uptime sehat untuk warna batang harian. Di bawah nilai ini, batang berwarna merah.
            'uptimeThreshold' => 95,
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->buildPayload($this->devices()));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unit' => ['required', 'string', 'max:255'],
            'kode_ruangan' => ['required', 'string', 'max:255'],
            'nama_ruangan' => ['nullable', 'string', 'max:255'],
            'ip_address' => [
                'bail',
                'required',
                'string',
                'ip',
                Rule::unique('finger_accesses', 'ip_address')
                    ->where(fn ($query) => $query->where('port', $request->integer('port'))),
            ],
            'port' => ['required', 'integer', 'between:1,65535'],
        ], [
            'unit.required' => 'Unit wajib diisi.',
            'unit.string' => 'Unit harus berupa teks.',
            'kode_ruangan.required' => 'Kode ruangan wajib diisi.',
            'kode_ruangan.string' => 'Kode ruangan harus berupa teks.',
            'nama_ruangan.string' => 'Nama ruangan harus berupa teks.',
            'ip_address.required' => 'IP address wajib diisi.',
            'ip_address.ip' => 'Format IP address tidak valid.',
            'ip_address.unique' => 'Kombinasi IP address dan port sudah terdaftar.',
            'port.required' => 'Port wajib diisi.',
            'port.integer' => 'Port harus berupa bilangan bulat.',
            'port.between' => 'Port harus antara 1 sampai 65535.',
        ]);

        $device = FingerAccess::create([
            'unit' => $validated['unit'],
            'kode_ruangan' => $validated['kode_ruangan'],
            'nama_ruangan' => $validated['nama_ruangan'] ?? null,
            'ip_address' => $validated['ip_address'],
            'port' => (int) $validated['port'],
            'status' => 'unknown',
        ]);

        return response()->json([
            'data' => [
                'id' => $device->id,
                'unit' => $device->unit,
                'kode_ruangan' => $device->kode_ruangan,
                'nama_ruangan' => $device->nama_ruangan,
                'ip_address' => $device->ip_address,
                'port' => $device->port,
                'status' => $device->status,
            ],
        ], 201);
    }

    /**
     * Kirim status dashboard sebagai Server-Sent Events.
     *
     * Satu koneksi ditutup setelah finger.stream_seconds detik.
     * Browser menyambung ulang sendiri setelah event "close".
     */
    public function stream(): StreamedResponse
    {
        $streamSeconds = (float) config('finger.stream_seconds', 60);
        $interval = max(1, (int) config('finger.interval', 10));

        return response()->stream(function () use ($streamSeconds, $interval) {
            // Buffer PHP harus mati agar tiap event langsung sampai ke browser.
            // Saat test, PHPUnit memakai buffer untuk menangkap output. Buffer itu
            // tidak boleh dimatikan, karena harness akan kehilangan hasilnya.
            // Jadi pembersihan buffer hanya berjalan di luar test.
            if (! app()->runningUnitTests()) {
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
            }

            @ob_implicit_flush(true);

            $start = microtime(true);

            do {
                $payload = $this->buildPayload($this->devices());

                echo "event: status\n";
                echo 'data: '.json_encode($payload)."\n\n";

                flush();

                if (connection_aborted()) {
                    break;
                }

                if ($streamSeconds <= 0) {
                    break;
                }

                sleep($interval);
            } while (microtime(true) - $start < $streamSeconds);

            // Event close membuat browser tahu stream selesai dengan rapi.
            echo "event: close\n";
            echo "data: {}\n\n";

            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    public function export(): StreamedResponse
    {
        $payload = $this->buildPayload($this->devices());

        $filename = 'monitoring-finger-access-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($payload) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'unit',
                'kode_ruangan',
                'nama_ruangan',
                'ip_address',
                'port',
                'status',
                'last_checked_at',
                'uptime_24h',
            ]);

            foreach ($payload['units'] as $unit) {
                foreach ($unit['devices'] as $device) {
                    fputcsv($handle, [
                        $unit['name'],
                        $device['kode_ruangan'],
                        $device['nama_ruangan'],
                        $device['ip_address'],
                        $device['port'],
                        $device['status'],
                        $device['last_checked_at'],
                        $device['uptime_24h'],
                    ]);
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Collection<int, FingerAccess>
     */
    private function devices(): Collection
    {
        return FingerAccess::query()
            ->orderBy('unit')
            ->orderBy('kode_ruangan')
            ->orderBy('ip_address')
            ->orderBy('port')
            ->get();
    }

    /**
     * @param  Collection<int, FingerAccess>  $devices
     * @return array<string, mixed>
     */
    private function buildPayload(Collection $devices): array
    {
        $uptimes = $this->uptime->percentages($devices, (int) config('finger.uptime_hours', 24));

        $historyDays = max(1, (int) config('finger.history_days', 7));
        $histories = $this->uptime->dailyPercentages($devices, $historyDays);

        $summary = [
            'total' => $devices->count(),
            'online' => 0,
            'offline' => 0,
            'unknown' => 0,
        ];

        $units = [];

        foreach ($devices->groupBy('unit') as $unitName => $unitDevices) {
            $rows = [];

            foreach ($unitDevices as $device) {
                $status = $device->status ?: 'unknown';

                if (isset($summary[$status])) {
                    $summary[$status]++;
                }

                $history = [];

                foreach ($histories[$device->getKey()] ?? [] as $date => $percent) {
                    $history[] = [
                        'date' => $date,
                        'label' => Carbon::parse($date)->format('d/m'),
                        'percent' => $percent,
                    ];
                }

                $rows[] = [
                    'kode_ruangan' => $device->kode_ruangan,
                    'nama_ruangan' => $device->nama_ruangan,
                    'ip_address' => $device->ip_address,
                    'port' => $device->port,
                    'status' => $status,
                    'last_checked_at' => $device->last_checked_at?->format('Y-m-d H:i:s'),
                    'uptime_24h' => $uptimes[$device->getKey()] ?? null,
                    'history' => $history,
                ];
            }

            $units[] = [
                'name' => (string) $unitName,
                'devices' => $rows,
            ];
        }

        return [
            'updated_at' => $devices->max('last_checked_at')?->format('d-m-Y H:i:s'),
            'summary' => $summary,
            'history_days' => $historyDays,
            'units' => $units,
        ];
    }
}
