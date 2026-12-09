<?php

return [
    // Metode pengecekan: "tcp" (connect ke port 4370) atau "ping" (ICMP).
    'method' => env('FINGER_CHECK_METHOD', 'tcp'),

    // Port TCP perangkat finger access (ZKTeco default: 4370).
    'port' => (int) env('FINGER_DEVICE_PORT', 4370),

    // Batas waktu total satu batch pengecekan, dalam detik.
    'timeout' => (float) env('FINGER_CHECK_TIMEOUT', 2),

    // Jeda antar pengecekan pada finger:watch dan jeda antar event SSE dashboard, dalam detik.
    'interval' => (int) env('FINGER_CHECK_INTERVAL', 10),

    // Satu stream SSE ditutup setelah N detik. Browser lalu menyambung ulang sendiri.
    // Batas ini mencegah satu koneksi menahan worker php-fpm tanpa batas waktu.
    // Nilai 0 atau kurang membuat stream mengirim satu event lalu menutup diri.
    'stream_seconds' => (int) env('FINGER_STREAM_SECONDS', 60),

    // Rentang perhitungan kolom uptime, dalam jam.
    'uptime_hours' => (int) env('FINGER_UPTIME_HOURS', 24),

    // Jumlah hari riwayat uptime harian di dashboard, dalam hari.
    // Masa simpan log tidak boleh lebih pendek dari nilai ini.
    'history_days' => (int) env('FINGER_HISTORY_DAYS', 7),

    // Masa simpan log finger_access_logs, dalam hari.
    // Nilai ini tidak boleh lebih pendek dari jendela uptime.
    // Command finger:prune-logs memakai batas yang lebih tinggi bila nilai ini terlalu pendek.
    // Nilai di file ini tidak berubah saat command berjalan.
    'log_retention_days' => (int) env('FINGER_LOG_RETENTION_DAYS', 30),

    // Aktifkan scheduler finger:check tiap menit (untuk deployment tanpa worker).
    'schedule_enabled' => (bool) env('FINGER_SCHEDULE_ENABLED', false),
];
