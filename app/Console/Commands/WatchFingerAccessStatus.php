<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Throwable;

class WatchFingerAccessStatus extends Command
{
    protected $signature = 'finger:watch {--interval= : Jeda antar pengecekan dalam detik}';

    protected $description = 'Jalankan finger:check terus-menerus (worker monitoring)';

    public function handle(): int
    {
        $interval = (int) ($this->option('interval') ?: config('finger.interval', 10));
        $interval = max(1, $interval);

        $this->info(sprintf(
            'Memulai monitoring finger access, cek tiap %d detik. Tekan Ctrl+C untuk berhenti.',
            $interval
        ));

        while (true) {
            try {
                $this->callSilent('finger:check');
            } catch (Throwable $e) {
                // Jangan hentikan loop hanya karena satu iterasi gagal.
                $this->error('Pengecekan gagal: '.$e->getMessage());
            }

            sleep($interval);
        }
    }
}
