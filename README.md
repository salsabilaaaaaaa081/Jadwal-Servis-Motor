# Jadwal Servis Motor

Aplikasi web PHP satu file (`index.php`) untuk melacak kapan komponen motor perlu diservis. Tanpa database, tanpa login — cukup buka di browser.

**Live:** https://jadwalservismotor.gt.tc/ · demo: https://jadwalservismotor.gt.tc/?demo=1 (hosting InfinityFree)

> **UTS (Tugas 2):** aplikasi dilanjutkan hingga memiliki tiga fitur yang berfungsi dan satu fitur diuji dengan *Boundary Value Analysis*. Laporan lengkap: [`laporan/Laporan-UTS-Jadwal-Servis-Motor-Shalsabilla-531424019.pdf`](laporan/Laporan-UTS-Jadwal-Servis-Motor-Shalsabilla-531424019.pdf). Salinan sesi chat LLM: [`sesi-chat-uts.md`](sesi-chat-uts.md).

## Tangkapan layar

**Beranda — formulir data motor & komponen**

![Beranda](screenshots/01-beranda.png)

**Demo — hasil jadwal servis (data contoh)**

![Demo hasil jadwal](screenshots/02-demo-hasil-jadwal.png)

**Fitur 2 — catat servis selesai + riwayat**

![Catat servis selesai](screenshots/03-catat-servis-selesai-riwayat.png)

**Fitur 3 — cari/filter status + ekspor CSV**

![Cari dan filter](screenshots/04-cari-filter-status.png)

**Validasi BVA — nama komponen 31 karakter ditolak**

![Validasi BVA](screenshots/05-validasi-bva-31-karakter.png)

**Tampilan mobile**

![Mobile](screenshots/06-mobile-demo.png)

**Mode gelap**

![Mode gelap](screenshots/07-mode-gelap.png)

## Masalah & pengguna

Pengendara motor harian, pengemudi ojek online, dan kurir sering lupa kapan terakhir mengganti oli, filter, atau kampas rem. Jadwal servis punya dua ukuran sekaligus — jarak tempuh dan waktu — sehingga sulit dipantau:

- Servis telat membuat mesin cepat aus.
- Servis terlalu cepat memboroskan uang.

Aplikasi ini menghitung sisa jarak **dan** sisa waktu untuk setiap komponen, lalu menampilkan mana yang paling cepat jatuh tempo beserta penyebabnya.

## Tiga fitur

1. **Jadwal servis otomatis** — dari odometer, rata-rata km per hari, dan riwayat servis tiap komponen. Dua ukuran sekaligus: sisa jarak (`km terakhir + interval km − odometer`) dan sisa waktu (`tanggal terakhir + interval bulan`); yang paling cepat tiba dipakai dan penyebabnya dicatat. Status berwarna: Terlambat (< 0 hari), Segera (0–7 hari), Bulan ini (8–30 hari), Aman (> 30 hari). Dilengkapi ringkasan jumlah komponen jatuh tempo ≤ 30 hari dan total perkiraan biayanya, tabel terurut dari yang paling mendesak, validasi dengan pesan galat per baris, dan data contoh 6 komponen (tombol **Coba data contoh**, `?demo=1`).
2. **Catat servis selesai + riwayat** — tombol **✓ Servis selesai** pada tiap baris memperbarui km terakhir servis menjadi odometer sekarang dan tanggal terakhir servis menjadi hari ini, menghitung ulang jadwal berikutnya, dan mencatatnya ke daftar riwayat servis selama sesi browser (tanpa login, tanpa database).
3. **Cari/filter status + ekspor CSV** — cari komponen berdasarkan nama dan/atau saring berdasarkan status, lalu unduh jadwal sebagai `jadwal-servis-motor.csv` untuk disimpan atau dibuka di aplikasi spreadsheet.

Lainnya: tanggal "hari ini" dapat diubah (default hari ini, zona waktu **Asia/Makassar**), tampilan responsif (tabel berubah menjadi kartu di layar kecil), mode gelap lewat `prefers-color-scheme`, dan semua output di-escape dengan `htmlspecialchars`.

## Cara menjalankan

Butuh **PHP 7.4+** (diuji pada PHP 8.4.8). Letakkan terminal di folder ini, lalu:

```
php -S localhost:8000
```

Buka http://localhost:8000. Untuk demo instan: http://localhost:8000/?demo=1.

## Format komponen

Satu komponen per baris di textarea, dipisah titik koma:

```
Nama; Interval km; Interval bulan; Km terakhir servis; Tanggal terakhir servis; Biaya (opsional)
```

- **Nama** — wajib diisi, **maksimal 30 karakter**.
- **Interval km** / **Interval bulan** — isi `0` jika ukuran itu tidak dipakai. Keduanya tidak boleh `0` sekaligus.
- **Km terakhir servis** — tidak boleh melebihi odometer sekarang.
- **Tanggal terakhir servis** — `YYYY-MM-DD` atau `DD/MM/YYYY`, tidak boleh lebih baru dari tanggal hari ini.
- **Biaya** — opsional, angka (mis. `55000`; pemisah ribuan seperti `55.000` juga diterima). Dipakai untuk total perkiraan biaya.

Contoh isi:

```
Oli mesin; 3000; 3; 45500; 2026-09-23; 55000
Oli gardan; 8000; 12; 39950; 2026-02-15; 30000
Kampas rem depan; 10000; 0; 39450; 2026-05-26; 85000
V-belt dan roller CVT; 15000; 24; 48250; 2026-11-22; 250000
```

> **Catatan:** interval pada data contoh hanya contoh umum. Sesuaikan dengan buku manual motor Anda.

## Pengujian UTS — Boundary Value Analysis

Aturan yang diuji: **nama komponen maksimal 30 karakter** (batas atas 30, inklusif). Isian lain dijaga tetap valid dan sama (odometer 48.250 km, 45 km/hari, 2026-12-17, interval 10.000 km/12 bulan, km terakhir 39.450, tanggal terakhir 2026-06-17, biaya Rp85.000), dimasukkan lewat antarmuka aplikasi.

| ID | Masukan | Diharapkan | Aktual | Status |
|---|---|---|---|---|
| BVA-1 | "Aki kering motor matic harian" (29 karakter) | Diterima, hasil tampil | Diterima, hasil tampil | Lulus |
| BVA-2 | "Filter udara mesin motor matic" (30 karakter) | Diterima, hasil tampil | Diterima, hasil tampil | Lulus |
| BVA-3 | "Busi iridium motor matic harian" (31 karakter) | Ditolak dengan pesan galat | Ditolak: "nama komponen maksimal 30 karakter (sekarang 31 karakter)" | Lulus |

Bukti tangkapan layar tiap kasus ada di folder [`bukti/`](bukti/) dan di laporan PDF.
