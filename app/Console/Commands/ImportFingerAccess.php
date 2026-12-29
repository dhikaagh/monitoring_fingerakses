<?php

namespace App\Console\Commands;

use App\Models\FingerAccess;
use Illuminate\Console\Command;

class ImportFingerAccess extends Command
{
    protected $signature = 'finger:import {file : Path file CSV daftar perangkat}';

    protected $description = 'Import daftar perangkat finger access dari file CSV';

    /**
     * Pemetaan nama kolom CSV (sudah dinormalisasi) ke kolom database.
     *
     * @var array<string, string>
     */
    private const COLUMNS = [
        'unit' => 'unit',
        'kode_ruangan' => 'kode_ruangan',
        'kode' => 'kode_ruangan',
        'nama_ruangan' => 'nama_ruangan',
        'nama' => 'nama_ruangan',
        'ip_address' => 'ip_address',
        'ip' => 'ip_address',
        'port' => 'port',
    ];

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error("Gagal membuka file: {$path}");

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $header = null;
        $defaultPort = (int) config('finger.port', 4370);

        try {
            while (($row = fgetcsv($handle)) !== false) {
                // Lewati baris kosong.
                if ($row === [null] || $this->isEmptyRow($row)) {
                    continue;
                }

                if ($header === null) {
                    $header = $this->normalizeHeader($row);

                    continue;
                }

                $data = [];

                foreach ($header as $index => $column) {
                    if ($column === null) {
                        continue;
                    }

                    $data[$column] = trim((string) ($row[$index] ?? ''));
                }

                $ip = $data['ip_address'] ?? '';

                if ($ip === '') {
                    $skipped++;

                    continue;
                }

                $port = $this->parsePort($data['port'] ?? '', $defaultPort);

                if ($port === null) {
                    $skipped++;

                    continue;
                }

                $attributes = array_filter([
                    'unit' => $data['unit'] ?? null,
                    'kode_ruangan' => $data['kode_ruangan'] ?? null,
                    'nama_ruangan' => $data['nama_ruangan'] ?? null,
                ], static fn ($value) => $value !== null && $value !== '');

                $device = FingerAccess::query()
                    ->where('ip_address', $ip)
                    ->where('port', $port)
                    ->first();

                if ($device === null) {
                    FingerAccess::create(array_merge($attributes, [
                        'ip_address' => $ip,
                        'port' => $port,
                        'status' => 'unknown',
                    ]));

                    $created++;

                    continue;
                }

                $device->update($attributes);
                $updated++;
            }
        } finally {
            fclose($handle);
        }

        if ($header === null) {
            $this->error('File CSV kosong atau tidak memiliki baris header.');

            return self::FAILURE;
        }

        $this->info("Import selesai. Dibuat: {$created}, diperbarui: {$updated}, dilewati: {$skipped}.");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string|null>  $row
     * @return array<int, string|null>
     */
    private function normalizeHeader(array $row): array
    {
        return array_map(function ($value) {
            $value = strtolower(trim((string) $value));
            // Buang BOM pada kolom pertama.
            $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
            $value = preg_replace('/\s+/', '_', $value);

            return self::COLUMNS[$value] ?? null;
        }, $row);
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parsePort(string $rawPort, int $defaultPort): ?int
    {
        if ($rawPort === '') {
            return $defaultPort;
        }

        if (! ctype_digit($rawPort)) {
            return null;
        }

        $port = (int) $rawPort;

        if ($port < 1 || $port > 65535) {
            return null;
        }

        return $port;
    }
}
