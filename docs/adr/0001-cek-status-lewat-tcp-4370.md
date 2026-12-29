# 0001. Cek status perangkat lewat TCP port 4370, bukan ICMP

- **Status:** Diperbarui oleh ADR 0007
- **Tanggal:** 2026-12-09

## Konteks

Perangkat finger access harus dipantau statusnya. Ada dua cara umum: ICMP `ping`, atau
koneksi ke port layanan perangkat.

`ping` hanya membuktikan host hidup. Perangkat bisa menjawab `ping` tetapi layanannya mati.
Selain itu, banyak jaringan pabrik memblokir ICMP antar-VLAN.

## Keputusan

Status ditentukan dengan membuka koneksi TCP ke port `4370`, port layanan ZKTeco.
Koneksi berhasil berarti `online`. Koneksi gagal berarti `offline`.

Metode ICMP tetap tersedia sebagai cadangan lewat `FINGER_CHECK_METHOD=ping`.

## Konsekuensi

- Hasil lebih dekat ke kondisi nyata: yang diuji adalah layanan aplikasi, bukan hanya host.
- Hasil bisa diverifikasi manual dengan `nc -vz <ip> 4370`.
- Host aplikasi harus punya rute ke subnet perangkat, dan port `4370` harus terbuka.
- Semua koneksi dibuka bersamaan lalu ditunggu satu batas waktu batch. Biaya satu siklus
  tidak tumbuh linear terhadap jumlah perangkat.
