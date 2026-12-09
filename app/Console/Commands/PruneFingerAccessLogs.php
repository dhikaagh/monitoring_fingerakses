<?php

namespace App\Console\Commands;

use App\Models\FingerAccessLog;
use Illuminate\Console\Command;

class PruneFingerAccessLogs extends Command
{
    protected $signature = 'finger:prune-logs
        {--days= : Masa simpan log dalam hari. Menimpa config finger.log_retention_days.}
        {--dry-run : Hanya laporkan jumlah baris yang akan dihapus.}';

    protected $description = 'Hapus log transisi finger access yang lebih tua dari masa simpan';

    // Jumlah baris per iterasi hapus. Batch kecil mencegah tabel terkunci lama.
    private const BATCH_SIZE = 1000;

    public function handle(): int
    {
        $uptimeHours = max(1, (int) config('finger.uptime_hours', 24));
        $historyDays = max(1, (int) config('finger.history_days', 7));

        $days = $this->resolveDays($uptimeHours, $historyDays);
        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subDays($days);

        // Log terakhir tiap perangkat selalu disimpan.
        // finger:check memakai log terakhir untuk tahu status sebelumnya.
        // Bila semua log perangkat hilang, uptime perangkat itu salah lebih lama.
        $protectedIds = FingerAccessLog::query()
            ->groupBy('finger_access_id')
            ->selectRaw('max(id) as id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $prunable = fn () => FingerAccessLog::query()
            ->where('checked_at', '<', $cutoff)
            ->when($protectedIds !== [], fn ($query) => $query->whereNotIn('id', $protectedIds));

        $total = $prunable()->count();

        $this->info(sprintf(
            'Masa simpan %d hari. Batas waktu %s. Calon terhapus %d baris.',
            $days,
            $cutoff->toDateTimeString(),
            $total
        ));

        if ($dryRun) {
            $this->info(sprintf('Dry run. %d baris akan dihapus. Tidak ada baris yang dihapus.', $total));

            return self::SUCCESS;
        }

        $deleted = 0;

        do {
            $ids = $prunable()
                ->orderBy('id')
                ->limit(self::BATCH_SIZE)
                ->pluck('id')
                ->all();

            if ($ids === []) {
                break;
            }

            $deletedNow = FingerAccessLog::query()->whereIn('id', $ids)->delete();
            $deleted += $deletedNow;

            // Berhenti bila tidak ada baris yang benar-benar terhapus.
            // Ini mencegah loop tanpa akhir saat delete tidak berpengaruh.
            if ($deletedNow === 0) {
                break;
            }
        } while (count($ids) === self::BATCH_SIZE);

        $this->info(sprintf('Selesai. %d baris log dihapus.', $deleted));

        return self::SUCCESS;
    }

    /**
     * Tentukan masa simpan dalam hari.
     */
    private function resolveDays(int $uptimeHours, int $historyDays): int
    {
        $option = $this->option('days');

        $days = $option === null || $option === ''
            ? (int) config('finger.log_retention_days', 30)
            : (int) $option;

        $days = max(1, $days);

        // Pagar keselamatan: retensi tidak boleh lebih pendek dari jendela uptime.
        // Retensi juga tidak boleh lebih pendek dari riwayat uptime harian.
        // Bila log dihapus lebih awal, DeviceUptime kehilangan data.
        // Uptime lalu tampil salah, walaupun log baru masih ditulis.
        $minimumDays = max((int) ceil($uptimeHours / 24), $historyDays);

        if ($days < $minimumDays) {
            $this->warn(sprintf(
                'Masa simpan %d hari lebih pendek dari jendela uptime %d jam dan riwayat harian %d hari. Masa simpan dinaikkan ke %d hari.',
                $days,
                $uptimeHours,
                $historyDays,
                $minimumDays
            ));

            $days = $minimumDays;
        }

        return $days;
    }
}
