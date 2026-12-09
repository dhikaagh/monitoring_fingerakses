# 0004. Hapus log lama setiap hari, pertahankan log terakhir per perangkat

- **Status:** Diterima
- **Tanggal:** 2026-12-09

## Konteks

Tabel `finger_access_logs` tumbuh tanpa batas. Uptime hanya membaca jendela pendek:
24 jam untuk angka tunggal, dan beberapa hari untuk riwayat harian. Log yang jauh lebih tua
tidak dipakai lagi, tetapi tetap memakan ruang dan memperberat query.

## Keputusan

`php artisan finger:prune-logs` menghapus log yang lebih tua dari `FINGER_LOG_RETENTION_DAYS`
(default 30 hari). Perintah berjalan harian lewat scheduler, dalam batch 1000 baris.

Dua pagar berlaku:

1. Masa simpan tidak boleh lebih pendek dari jendela uptime dan riwayat harian. Bila lebih
   pendek, perintah memakai batas yang lebih tinggi dan menulis peringatan.
2. Log terakhir setiap perangkat selalu disimpan, walau lebih tua dari batas. Perangkat yang
   lama tidak pernah berubah status tetap punya satu titik acuan.

## Konsekuensi

- Tabel log berukuran terbatas dan bisa diprediksi.
- Uptime tidak bisa rusak karena datanya terhapus lebih awal.
- Riwayat lebih panjang dari masa simpan tidak mungkin ditampilkan. Bila butuh rentang lebih
  panjang, naikkan `FINGER_LOG_RETENTION_DAYS` lebih dulu.
- Penghapusan butuh proses scheduler. Pada deployment Docker, ini service `scheduler`.
  Tanpa service itu, log lama tidak pernah dihapus.
