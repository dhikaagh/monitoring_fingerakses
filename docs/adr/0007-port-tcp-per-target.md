# 0007. Port TCP per target pemantauan menggantikan satu port tetap 4370

- **Status:** Diterima (memperbarui ADR 0001)
- **Tanggal:** 2026-12-29

## Konteks

ADR 0001 mengunci semua pengecekan TCP pada satu port tetap `4370`.
Pendekatan itu tidak mendukung server dengan port selain `4370`.
Pendekatan itu juga tidak mendukung dua layanan pada satu alamat IP yang sama.

## Keputusan

1. Tabel `finger_accesses` menyimpan kolom `port` bertipe unsigned integer dengan default `4370`.
2. Migrasi mengisi `port = 4370` pada semua baris lama tanpa menghapus data atau log transisi.
3. Constraint unik pada `finger_accesses` berubah dari `ip_address` menjadi `(ip_address, port)`.
4. `DeviceStatusChecker` membuka koneksi TCP paralel ke `ip_address` dan `port` milik masing-masing target pemantauan.
5. `config('finger.port', 4370)` tetap menjadi nilai default saat target pemantauan tidak menyertakan port.
6. Mode cadangan `FINGER_CHECK_METHOD=ping` mengecek setiap `ip_address` unik satu kali, lalu memetakan hasilnya ke semua port pada IP tersebut.
7. Perintah `finger:check` mencatat status, log transisi, dan uptime secara terpisah per pasangan `(ip_address, port)`.

## Konsekuensi

- Satu alamat IP dapat memiliki beberapa target pemantauan dengan port berbeda.
- Jumlah query database pada satu siklus `finger:check` tetap konstan.
- Pengecekan paralel tetap berjalan dalam satu batas waktu batch.
