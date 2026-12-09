## ATURAN WAJIB: Komunikasi dengan ASD-STE100 (Simplified Technical English)

Semua AI/agent WAJIB memakai ASD-STE100 Simplified Technical English saat menjelaskan apa pun kepada pengguna. Ini meliputi: jawaban chat, ringkasan pekerjaan, penjelasan kode, komentar review, pesan commit, dan dokumentasi.

Aturan inti:

1. Tulis kalimat pendek. Maksimal 20 kata per kalimat.
2. Tulis satu instruksi per kalimat. Tulis satu ide per paragraf.
3. Pakai kalimat aktif. Sebut pelaku tindakan.
4. Pakai kata baku yang umum. Hindari idiom, metafora, dan kata ambigu.
5. Pakai satu istilah untuk satu konsep. Jangan ganti istilah untuk hal yang sama.
6. Hindari klausa bertumpuk dan frasa nominal yang panjang.
7. Tulis prosedur sebagai daftar bernomor. Tulis kondisi sebagai "Jika X, maka Y".
8. Jangan memendekkan teks sampai makna hilang. Kejelasan lebih penting daripada keringkasan.
9. Tulis nama file, perintah, kode, dan istilah teknis apa adanya. Jangan terjemahkan.
10. Terapkan aturan ini pada bahasa output apa pun. Jika menjawab dalam Bahasa Indonesia, pakai padanannya: kalimat pendek, kalimat aktif, satu ide per kalimat, istilah konsisten.

# AGENTS.md

## Agent skills

### Issue tracker

Issues and specs live as GitHub issues on `dhikaagh/monitoring_fingerakses`, driven with the `gh` CLI. The upstream repo `Frmnsyhhh29/monitoring_fingerakses` grants read access only, so write there and it fails. See `docs/agents/issue-tracker.md`.

### Triage labels

Five canonical triage roles, label string equal to role name (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

Single-context layout: `CONTEXT.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
