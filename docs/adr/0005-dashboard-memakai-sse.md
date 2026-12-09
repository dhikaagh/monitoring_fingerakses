# 0005. Dashboard memakai SSE, bukan WebSocket

- **Status:** Diterima
- **Tanggal:** 2026-12-09

## Konteks

Dashboard memperbarui status dengan polling setiap 10 detik. Setiap browser membuka
permintaan HTTP baru pada setiap siklus. Perubahan status bisa terasa lambat sampai satu
interval penuh.

Aliran data hanya satu arah: server memberi tahu browser. Browser tidak mengirim perintah
ke server.

## Keputusan

Dashboard memakai Server-Sent Events (SSE) lewat `EventSource` bawaan browser.

- Endpoint: `GET /finger-access/stream`.
- Setiap event memakai nama `status` dan berisi JSON yang sama dengan `/finger-access/data`.
- Satu stream ditutup setelah `FINGER_STREAM_SECONDS` (default 60 detik). Browser menyambung
  ulang sendiri.
- Bila SSE gagal dua kali, dashboard kembali ke polling biasa. Jadi tampilan tetap bekerja
  walau SSE diblokir jaringan.

WebSocket tidak dipakai, karena tidak ada data yang perlu dikirim dari browser ke server.

## Konsekuensi

- Tidak ada dependency baru. Tidak ada proses server tambahan. Sesuai ADR 0003.
- **Setiap koneksi SSE menahan satu worker php-fpm.** Ini risiko utama. `pm.max_children`
  dinaikkan di image Docker, dan umur stream dibatasi 60 detik supaya worker kembali bebas.
- nginx harus mematikan buffering untuk respons ini. Header `X-Accel-Buffering: no` dan
  `fastcgi_buffering off` dipakai bersama.
- Bila nanti butuh perintah dari browser ke server (misalnya menekan tombol cek ulang),
  keputusan ini perlu ditinjau ulang.
