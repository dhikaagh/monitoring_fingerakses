# 0003. Grafik uptime tanpa library JavaScript

- **Status:** Diterima
- **Tanggal:** 2026-12-09

## Konteks

Dashboard perlu menampilkan riwayat uptime harian per perangkat. Pilihan umum adalah
library grafik (Chart.js, ECharts, ApexCharts).

Dashboard ini berjalan di LAN pabrik dan sudah memakai HTML, CSS, dan JavaScript vanilla
tanpa proses build. Toolchain Vite dan Tailwind pernah ada sebagai sisa template, lalu
dihapus.

## Keputusan

Riwayat harian dirender sebagai deretan batang kecil memakai elemen `div` dan CSS variable
yang sudah ada. Nilai persentase disimpan di atribut `title` agar bisa dilihat saat hover.

Tidak ada library grafik, tidak ada proses build, tidak ada aset eksternal.

## Konsekuensi

- Halaman tetap satu berkas Blade. Tidak ada langkah build sebelum deploy.
- Tidak ada permintaan ke CDN. Halaman tetap tampil walau internet mati.
- Rendering harus ditulis dua kali: satu di Blade untuk muat awal, satu di JavaScript untuk
  pembaruan berkala. Keduanya harus menghasilkan markup yang sama.
- Batang hanya cocok untuk data kecil (7 hari, satu batang per hari). Bila nanti butuh grafik
  interaktif yang kompleks, keputusan ini perlu ditinjau ulang.
