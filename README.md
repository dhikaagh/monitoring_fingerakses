# Monitoring Finger Akses Unit 2

Sistem monitoring presensi fingerprint berbasis web untuk **PT Sanbe Farma Unit 2**.
Aplikasi ini menampilkan status **ONLINE/OFFLINE** setiap perangkat finger access
(sekitar 60 unit di ruangan pabrik, jaringan `192.168.202.x`, port TCP `4370`)
dan memperbarui dashboard secara near real time (SSE, fallback polling 10 detik).

Status ditentukan dengan **TCP connect ke port 4370** (bukan ICMP), karena port
tersebut memang port layanan perangkat ZKTeco. Metode ICMP `ping` tetap tersedia
sebagai fallback lewat `FINGER_CHECK_METHOD=ping`.

> Catatan: modul presensi/absensi (data kehadiran karyawan) **tidak** termasuk
> dalam ruang lingkup aplikasi ini.

## Arsitektur

```
Browser (dashboard, SSE /finger-access/stream)
        |
        v
   nginx (container "web", port 8000)
        |
        v
   php-fpm (container "app")
        |            \
        v             v
     MySQL        worker container
   (container       "finger:watch"  (loop tiap N detik)
    "db")                  |
                           v
                 perangkat fingerprint
                 192.168.202.x:4370 (TCP)
```

Worker menjalankan `finger:check` berulang-ulang. Setiap pengecekan membuka
koneksi TCP paralel (non-blocking + `stream_select`) ke semua perangkat sekaligus,
menyimpan `status` + `last_checked_at` di tabel `finger_accesses`, dan menulis
baris riwayat di `finger_access_logs` **hanya saat status berubah** (atau saat
pengamatan pertama). Riwayat inilah yang dipakai untuk kolom **Uptime 24 Jam**.

## Quickstart dengan Docker

1. Siapkan `.env` dari contoh, lalu isi `APP_KEY`:

   ```bash
   cp .env.example .env
   php artisan key:generate --show   # salin hasilnya ke APP_KEY di .env
   ```

   Variabel yang dipakai docker compose: `APP_KEY` (wajib), `APP_PORT` (default
   8000), `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`/`DB_ROOT_PASSWORD`, dan semua
   `FINGER_*`.

2. Build dan jalankan:

   ```bash
   docker compose up -d --build
   docker compose exec app php artisan db:seed
   ```

3. Buka <http://localhost:8000>.

4. (Opsional) phpMyAdmin lewat profile `tools`, di <http://localhost:8081>:

   ```bash
   docker compose --profile tools up -d phpmyadmin
   ```

5. Lihat log worker / jalankan sekali secara manual:

   ```bash
   docker compose logs -f worker
   docker compose exec worker php artisan finger:check
   ```

## Quickstart lokal (sqlite)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan finger:check      # cek status sekali
php artisan serve             # http://127.0.0.1:8000
php artisan finger:watch      # terminal lain: loop pengecekan
```

## Variabel environment

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `FINGER_CHECK_METHOD` | `tcp` | `tcp` = connect port 4370, `ping` = ICMP fallback |
| `FINGER_DEVICE_PORT` | `4370` | Port TCP perangkat finger access |
| `FINGER_CHECK_TIMEOUT` | `2` | Batas waktu total satu batch pengecekan (detik) |
| `FINGER_CHECK_INTERVAL` | `10` | Jeda pengecekan worker & interval fallback polling (detik) |
| `FINGER_STREAM_SECONDS` | `60` | Umur satu koneksi SSE sebelum ditutup dan disambung ulang (detik) |
| `FINGER_UPTIME_HOURS` | `24` | Rentang perhitungan kolom uptime (jam) |
| `FINGER_LOG_RETENTION_DAYS` | `30` | Masa simpan log transisi (hari). Dipakai `finger:prune-logs` |
| `FINGER_SCHEDULE_ENABLED` | `false` | `true` = `finger:check` tiap menit lewat scheduler (tanpa worker container) |

Scheduler menjalankan `finger:prune-logs` setiap hari pukul 02:00. Jalankan
`php artisan schedule:work` (atau cron `* * * * * php artisan schedule:run`).
Bila `FINGER_SCHEDULE_ENABLED=true`, scheduler juga menjalankan `finger:check`
tiap menit, sehingga worker container tidak diperlukan.

Pada Docker, container `scheduler` sudah menjalankan `schedule:work`.

## Retensi log

Tabel `finger_access_logs` hanya menyimpan **transisi status**, bukan setiap
siklus pengecekan. Tanpa penghapusan log lama, tabel ini tumbuh terus.

```bash
php artisan finger:prune-logs              # hapus log lebih tua dari batas
php artisan finger:prune-logs --days=90    # timpa masa simpan
php artisan finger:prune-logs --dry-run    # hitung saja, tanpa menghapus
```

- Masa simpan diatur `FINGER_LOG_RETENTION_DAYS` (default 30 hari).
- Retensi tidak boleh lebih pendek dari jendela uptime. Command menaikkan batas
  otomatis bila nilainya terlalu kecil.
- Log terakhir tiap perangkat selalu disimpan, karena `finger:check` memakainya
  untuk menentukan status sebelumnya.
- Penghapusan berjalan per 1000 baris agar tabel tidak terkunci lama.
- Jadwal harian ada di `routes/console.php` (02:00) dan berjalan lewat
  container `scheduler`.

## Import daftar perangkat dari CSV

```bash
php artisan finger:import storage/app/devices.csv
```

Format CSV (baris pertama header, nama kolom tidak peka huruf besar/kecil dan
spasi; alias `kode`, `nama`, `ip` juga diterima):

```csv
unit,kode_ruangan,nama_ruangan,ip_address
GBB Penicillin,R.140,PRINTED MATERIAL STORAGE AREA,192.168.202.23
GBB Penicillin,R.135A,VACANT,192.168.202.24
GBB Penicillin,R.134,REJECTED MATERIAL STORAGE,192.168.202.21
```

Baris tanpa `ip_address` dilewati. Import bersifat idempotent: perangkat dicocokkan
berdasarkan `ip_address` (`updateOrCreate`), jadi aman dijalankan berulang.

## Catatan deployment

- Host aplikasi harus berada di LAN yang sama (atau punya routing) ke subnet
  perangkat, misal `192.168.202.0/24`. Kalau container tidak bisa menjangkau LAN,
  gunakan `network_mode: host` pada service `worker` (dan sesuaikan `DB_HOST`)
  atau jalankan worker langsung di host.
- Port `4370` harus terbuka dari host/container ke perangkat (cek firewall dan
  VLAN).
- Bila suatu saat ICMP yang dipakai, set `FINGER_CHECK_METHOD=ping`; image
  Docker sudah menyertakan `iputils` (`ping`).
- Dashboard menerima status lewat **SSE** (`/finger-access/stream`). Bila SSE gagal dua kali,
  dashboard kembali ke polling `/finger-access/data`. Tidak butuh Node.js.
- Setiap koneksi SSE menahan satu worker php-fpm. Image Docker sudah menaikkan
  `pm.max_children` ke 25. Naikkan lagi bila jumlah layar dashboard bertambah.
- Bila dashboard di belakang reverse proxy lain, matikan buffering untuk `/finger-access/stream`.
- Container `scheduler` menjalankan `php artisan schedule:work`. Service ini yang
  menghapus log lama tiap hari. Tanpa service ini, log lama tidak dihapus.
- Bila hanya menjalankan sebagian service, sertakan `scheduler` bersama `worker`.
  Perintah `docker compose up` menjalankan semua service, jadi kasus ini hanya
  terjadi bila service dijalankan satu per satu.
- Export CSV tersedia di tombol **Export CSV** (`/finger-access/export`).

## Troubleshooting

| Gejala | Yang dicek |
| --- | --- |
| Semua perangkat OFFLINE | Host/container salah subnet, firewall memblokir, atau IP perangkat berubah. Cek `ip route`, lalu `docker compose exec worker php artisan finger:check` |
| Port 4370 tertutup | Uji dari host: `nc -vz 192.168.202.23 4370`. Bila gagal, perangkat mati / IP salah / port berbeda |
| Container tidak bisa ke LAN | Docker bridge tidak punya rute ke `192.168.202.x`. Pakai `network_mode: host` atau jalankan worker di host |
| Dashboard tidak update | Cek `docker compose logs worker`. Pastikan `FINGER_CHECK_INTERVAL` wajar dan worker hidup |
| Status berubah-ubah | Naikkan `FINGER_CHECK_TIMEOUT` (misal `3`) untuk jaringan lambat |
| Migrasi gagal saat start | Container `db` belum siap. Entrypoint otomatis retry 10x; cek `docker compose logs db` |

## Belum termasuk

- Modul presensi/absensi (log kehadiran, shift, rekap).
- Data karyawan dan pemetaan fingerprint ke karyawan.
- Laporan absensi (harian/bulanan, export Excel).
- Autentikasi & hak akses pengguna dashboard.

## Roadmap

- Notifikasi WhatsApp/Telegram saat perangkat OFFLINE lebih dari N menit.
- Import data perangkat langsung dari file export perangkat.
- Autentikasi dashboard (lihat issue #6 di tracker).

## Testing

```bash
php artisan test
./vendor/bin/pint
```

Test berjalan otomatis di GitHub Actions pada setiap push dan pull request
(`.github/workflows/tests.yml`, PHP 8.3).
