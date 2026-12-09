# CONTEXT.md — Glosarium Domain

Dokumen ini menjelaskan istilah yang dipakai di kode, issue, dan dokumen repo ini.
Pakai istilah di sini. Jangan pakai sinonim yang tercantum di kolom "Jangan pakai".

Ruang lingkup: aplikasi ini **hanya** memantau status jaringan perangkat finger access.
Aplikasi ini **bukan** sistem presensi.

---

## Perangkat dan lokasi

| Istilah | Arti | Jangan pakai |
| --- | --- | --- |
| **Perangkat finger access** | Mesin absensi ZKTeco yang tertanam di dinding ruangan. Punya alamat IP dan melayani port TCP `4370`. Ini yang dipantau. | "device", "server", "mesin absen" |
| **Unit** | Kelompok produksi tempat perangkat berada. Contoh: `GBB Penicillin`. Satu unit berisi banyak perangkat. | "line", "plant" |
| **Kode ruangan** | Kode ruangan tempat perangkat dipasang. Contoh: `R.135A`. | "kode", "room" |
| **Nama ruangan** | Nama panjang ruangan. Contoh: `PRINTED MATERIAL STORAGE AREA`. | "nama" |
| **Status** | Hasil pemantauan terakhir sebuah perangkat. Nilainya tepat tiga: `online`, `offline`, `unknown`. | "kondisi", "state" |

---

## Pemantauan

| Istilah | Arti | Jangan pakai |
| --- | --- | --- |
| **Siklus pengecekan** | Satu eksekusi `php artisan finger:check`. Satu siklus memeriksa semua perangkat sekaligus. | "sweep", "polling worker" |
| **Transisi** | Perubahan status sebuah perangkat antara dua siklus. Contoh: `online` menjadi `offline`. | "perubahan", "flip" |
| **Log transisi** | Satu baris di tabel `finger_access_logs`. Ditulis **hanya** saat transisi, atau saat pengamatan pertama. | "riwayat lengkap", "log pengecekan" |
| **Worker** | Proses `php artisan finger:watch`. Menjalankan siklus pengecekan berulang. | "daemon", "agent" |
| **Scheduler** | Proses `php artisan schedule:work`. Menjalankan tugas terjadwal. Saat ini: penghapusan log lama setiap hari. | "cron" (cron hanya pemicunya) |

---

## Uptime dan retensi

| Istilah | Arti | Jangan pakai |
| --- | --- | --- |
| **Uptime** | Persentase waktu sebuah perangkat berstatus `online` di dalam satu jendela waktu. Nilainya 0–100. | "availability", "ketersediaan" |
| **Jendela uptime** | Rentang perhitungan uptime angka tunggal. Diatur `FINGER_UPTIME_HOURS`, default 24 jam. | "periode" |
| **Riwayat harian** | Uptime per hari kalender selama N hari terakhir. Diatur `FINGER_HISTORY_DAYS`, default 7 hari. | "grafik uptime", "history" |
| **Masa simpan log** | Batas umur log transisi sebelum dihapus. Diatur `FINGER_LOG_RETENTION_DAYS`, default 30 hari. | "retensi" tanpa kata "log" |
| **Penghapusan log lama** | Tindakan `php artisan finger:prune-logs`. Menghapus log transisi yang lebih tua dari masa simpan. | "pembersihan", "pruning" |

**Aturan yang mengikat dua istilah terakhir:** masa simpan log tidak boleh lebih pendek
dari jendela uptime dan riwayat harian. Bila lebih pendek, `finger:prune-logs` memakai
batas yang lebih tinggi dan menulis peringatan.

---

## Komponen aplikasi

| Istilah | Arti | Jangan pakai |
| --- | --- | --- |
| **Dashboard** | Halaman `/`. Menampilkan status, ringkasan, dan riwayat harian. | "halaman utama", "frontend" |
| **Data endpoint** | `/finger-access/data`. Mengembalikan JSON untuk pembaruan dashboard. | "API" (tidak ada API publik) |
| **Export CSV** | `/finger-access/export`. Mengunduh tabel status sebagai CSV. | "laporan" |

---

## Di luar ruang lingkup

Istilah berikut sering muncul, tetapi **tidak** termasuk aplikasi ini. Jangan pakai
sebagai nama fitur:

- **Presensi / absensi** — data kehadiran karyawan, shift, dan rekap. Bukan bagian aplikasi ini.
- **Karyawan** — pemetaan sidik jari ke orang. Bukan bagian aplikasi ini.
