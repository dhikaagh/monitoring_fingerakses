# 0002. Tulis log hanya saat status berubah

- **Status:** Diterima
- **Tanggal:** 2026-12-09

## Konteks

Worker menjalankan satu siklus pengecekan setiap 10 detik. Dengan sekitar 60 perangkat,
penulisan satu baris log per siklus menghasilkan sekitar 518.000 baris per hari.

Uptime hanya butuh titik perubahan status, bukan setiap pengamatan.

## Keputusan

Log transisi ditulis **hanya** bila status berubah, atau bila perangkat diamati pertama kali.
Siklus dengan status sama tidak menulis apa pun.

Uptime dihitung dengan menelusuri segmen waktu antar baris log: setiap baris berlaku sampai
baris berikutnya, dan baris terakhir berlaku sampai waktu sekarang.

## Konsekuensi

- Volume log turun drastis. Isinya hanya kejadian yang bermakna.
- Uptime tetap akurat, karena segmen waktu merekonstruksi seluruh rentang.
- Siklus tanpa transisi tidak meninggalkan jejak. "Perangkat dicek kapan terakhir" hanya
  tersimpan di kolom `last_checked_at`, bukan di log.

Bila log terakhir berada **sebelum** jendela uptime, log itu tetap dipakai sebagai status
awal jendela. Tanpa aturan ini, perangkat yang stabil tampil tanpa nilai uptime, karena
tidak punya log di dalam jendela.
