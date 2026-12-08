# Monitoring Finger Akses Unit 2 — Penjelasan Teknis (versi awam)

Dokumen ini menjelaskan **aplikasi apa ini, pakai apa, dan bagaimana cara kerjanya**, ditulis
untuk pembaca yang berlatar IT tetapi tidak mendalami pemrograman. Semua klaim di sini bisa
dibuktikan dari kode di repo ini (rujukan file disertakan).

---

## 1. Aplikasi ini untuk apa

Memantau status **ONLINE / OFFLINE** perangkat finger access (mesin absensi ZKTeco) di
lingkungan PT Sanbe Farma Unit 2 — sekitar **60 unit** yang tersebar di ruangan pabrik,
berada di jaringan `192.168.202.x` dan melayani port TCP `4370`.

Dashboard web menampilkan status tiap perangkat per unit/ruangan, ringkasan total online &
offline, serta kolom **uptime 24 jam**. Halaman memperbarui diri otomatis setiap **10 detik**.

> **Bukan** aplikasi presensi. Data kehadiran karyawan, shift, dan rekap absensi **tidak**
> termasuk ruang lingkup.

---

## 2. Dependency pemrograman

| # | Komponen | Versi | Fungsinya (bahasa awam) |
|---|---|---|---|
| 1 | **PHP** | 8.3 | Bahasa pemrograman yang menjalankan aplikasi di sisi server. |
| 2 | **Laravel** | 13.24.0 | Kerangka kerja (framework) PHP. Menyediakan routing URL, koneksi database, penjadwalan, dan perintah `artisan`. |
| 3 | **Blade** | bawaan Laravel | Mesin template untuk menyusun halaman HTML. Bukan framework frontend seperti React/Vue. |
| 4 | **JavaScript vanilla** | — | Kode kecil di halaman untuk mengambil data status tiap 10 detik. Tanpa library JS. |
| 5 | **CSS vanilla** | — | Tampilan ditulis langsung di file view, tanpa framework CSS. |

Catatan penting soal **Tailwind**: Tailwind terpasang di `package.json` tetapi **tidak dipakai**
di halaman dashboard. Itu sisa template bawaan Laravel. Halaman dashboard (`resources/views/finger-access/index.blade.php`)
memakai CSS biasa yang ditulis langsung. Jadi Tailwind **tidak** perlu disebut sebagai bagian UI.

Dependency langsung di `composer.json` hanya dua:

```json
"laravel/framework": "^13.8",   // kerangka kerja + koneksi DB + console command
"laravel/tinker": "^3.0"        // REPL untuk debug, tidak dipakai saat aplikasi berjalan
```

Sisanya (77 package) adalah dependency tidak langsung yang ditarik Laravel sendiri.

Untuk developer: **Composer** (pengelola package PHP), **PHPUnit 12.5** + **Mockery**
(pengujian otomatis), **Pint** (perapian gaya kode).

---

## 3. Komponen & alat deployment (bukan dependency kode)

| # | Komponen | Fungsinya |
|---|---|---|
| 1 | **Docker** | Mengemas aplikasi jadi container agar konsisten antara laptop developer dan server. |
| 2 | **nginx 1.27** | Web server: menerima permintaan browser, meneruskan ke aplikasi. |
| 3 | **PHP-FPM 8.3** | Proses yang menjalankan kode PHP. |
| 4 | **MySQL 8.4** | Database saat aplikasi berjalan di server (via Docker). |
| 5 | **SQLite** | Database ringan untuk pengembangan & pengujian di komputer lokal. |
| 6 | **Worker** | Proses latar yang mengecek status semua perangkat setiap 10 detik (`php artisan finger:watch`). |

---

## 4. Bagaimana pemantauan terjadi

```
Browser (dashboard, ambil data tiap 10 detik)
        │
        ▼
   nginx  ──►  PHP-FPM / Laravel  ──►  MySQL
                     ▲
                     │
              worker (loop tiap 10 detik)
                     │
                     ▼
        perangkat finger access 192.168.202.x : 4370 (TCP)
```

Satu siklus pengecekan:

1. Worker memanggil `php artisan finger:check` setiap 10 detik.
2. Aplikasi membuka koneksi **TCP ke port 4370** semua perangkat **sekaligus** (paralel).
3. Batas waktu satu batch: **2 detik** total untuk semua perangkat — bukan 2 detik per perangkat.
4. Hasilnya biner: koneksi berhasil → **ONLINE**, gagal → **OFFLINE**.
5. Status disimpan di database, lalu dashboard menampilkannya.

Memakai **TCP connect ke port 4370**, bukan ICMP `ping`, karena port itulah layanan asli
perangkat ZKTeco. `ping` hanya disediakan sebagai cadangan lewat pengaturan
`FINGER_CHECK_METHOD=ping`.

Riwayat status hanya ditulis **saat status berubah** (atau saat pengamatan pertama). Riwayat
inilah yang dipakai menghitung kolom **Uptime 24 Jam**. Riwayat juga bisa diunduh sebagai CSV
lewat tombol **Export CSV**.

---

## 5. Bagian mana yang berkomunikasi memantau perangkat

**Tidak ada library/paket monitoring tambahan.** Komunikasi ke perangkat dilakukan oleh
**fungsi bawaan PHP** yang sudah ada di dalam bahasa itu sendiri.

| Tugas komunikasi | Siapa yang mengerjakan | Jenis |
|---|---|---|
| **Memantau perangkat** (cek `192.168.202.x:4370` hidup atau tidak) | `stream_socket_client()` + `stream_select()` — fungsi inti PHP | **Bawaan PHP**, bukan dependency |
| Fallback ICMP (kalau `FINGER_CHECK_METHOD=ping`) | perintah OS `ping -c 1 -W 1 <ip>` via `exec()` | **Biner OS** (`iputils`) |
| **Bicara ke database server** | ekstensi `pdo_mysql` → dipakai Laravel Eloquent | Ekstensi PHP + `laravel/framework` |
| Mengatur jadwal / loop pengecekan | `Illuminate\Console\Command`, `Cache::lock` dari `laravel/framework` | Dependency |

Lokasinya di kode — `app/Services/DeviceStatusChecker.php`:

```
:95    $socket = @stream_socket_client("tcp://{$ip}:{$port}", ...,
:100        STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT   ← buka koneksi tanpa menunggu
:107   @stream_set_blocking($socket, false);
:119   $ready = @stream_select($read, $write, $except, $seconds, $microseconds);  ← tunggu semua sekaligus
:137   $results[$ip] = @stream_socket_get_name($socket, true) !== false;  ← ya/tidak: tersambung
:165   "ping -c 1 -W 1 {$host}"                                    ← hanya jika method=ping
```

Pemanggilnya: `app/Console/Commands/CheckFingerAccessStatus.php` (satu siklus) dan
`app/Console/Commands/WatchFingerAccessStatus.php` (loop tiap 10 detik).

**Kenapa tidak memakai Zabbix / Prometheus / Nagios / SNMP?**
Karena tugasnya sangat sempit: "port 4370 bisa dibuka atau tidak". Satu panggilan
`stream_socket_client()` sudah menjawabnya. Menarik library monitoring hanya menambah
komponen yang harus dipasang, dikonfigurasi, dan bisa rusak — tanpa menambah akurasi.

---

## 6. Koreksi istilah: perangkat vs server

Penting agar tidak salah paham:

- **Yang dipantau** = **perangkat finger access** — mesin absensi ZKTeco tertanam di dinding
  ruangan (`192.168.202.23`, dst.). Perangkat ini melayani port TCP kecil, tetapi **bukan
  server** dalam arti komputer.
- **"Server" aplikasi ini** = nginx (web), PHP-FPM (aplikasi), MySQL (database), dan worker
  (pengecek). **Worker** itulah yang berperan sebagai "monitoring agent".

---

## 7. Verifikasi manual (bisa dicoba siapa saja)

Metode yang dipakai aplikasi **sama persis** dengan perintah biasa ini, jadi hasilnya bisa
dicek tangan kapan saja dari server:

```bash
nc -vz 192.168.202.23 4370      # atau:
telnet 192.168.202.23 4370
```

Berhasil tersambung = aplikasi akan menampilkan ONLINE. Ditolak/timeout = OFFLINE.

---

## 8. Catatan: aplikasi ini TIDAK memakai AI

Tidak ada model, tidak ada API layanan AI, tidak ada panggilan ke internet. Seluruh keputusan
bersifat **deterministik dan bisa dihitung ulang**:

| Yang terlihat "pintar" | Sebenarnya apa |
|---|---|
| Cek 60 perangkat sekaligus dalam 2 detik | Trik I/O: socket non-blocking + `stream_select()`. Bukan AI. |
| Tahu perangkat ONLINE/OFFLINE | Hasil koneksi TCP berhasil/gagal. Biner. |
| Angka "Uptime 24 jam" | Penjumlahan durasi status online dari riwayat. Aritmetika, bukan model. |

Ini justru kelebihan untuk lingkungan pabrik:

- **Tidak butuh internet** — server tetap jalan walau koneksi luar mati.
- **Tidak ada data keluar** — IP perangkat dan data pabrik tidak dikirim ke pihak ketiga.
- **Tidak ada biaya langganan** bulanan.
- **Bisa diaudit** — kalau suatu perangkat dibilang OFFLINE, jawabannya bisa dibuktikan dengan
  satu perintah `nc` (lihat bagian 7).

---

## 9. Batasan saat ini (jujur, apa adanya)

- **Belum ada autentikasi** — dashboard dan export CSV terbuka bagi siapa pun yang bisa
  mengakses alamatnya. Cocok untuk jaringan internal, **tidak** untuk dipublikasikan ke internet.
- **Pembaruan status memakai polling** 10 detik, belum real-time (SSE/WebSocket).
- **Riwayat uptime** baru menyimpan transisi status, belum grafik harian/mingguan.
- **Belum ada notifikasi** otomatis (WhatsApp/Telegram) saat perangkat OFFLINE.
- Server harus berada di **LAN yang sama** atau punya rute ke `192.168.202.0/24`, dan port
  `4370` harus terbuka dari server ke perangkat.

---

## 10. Ringkasan satu paragraf

Aplikasi ini adalah dashboard monitoring berbasis **PHP 8.3 + Laravel 13**, disajikan lewat
**nginx**, dengan data di **MySQL**, dikemas memakai **Docker**, dan **SQLite** untuk
pengembangan lokal. Pemantauan perangkat dilakukan **langsung oleh fungsi jaringan bawaan PHP**
(koneksi TCP ke port 4370), tanpa aplikasi monitoring tambahan dan **tanpa AI**. Hasilnya
adalah status ONLINE/OFFLINE yang bisa diverifikasi manual dengan satu perintah `nc`.
