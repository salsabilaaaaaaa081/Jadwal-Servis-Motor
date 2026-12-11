# Jadwal Servis Motor

Aplikasi web PHP satu file (`index.php`) untuk melacak kapan komponen motor perlu diservis. Tanpa database, tanpa login — cukup buka di browser.

## Tangkapan layar

**Desktop**

<img src="screenshots/desktop.png" alt="Tampilan desktop: formulir data motor dan tabel hasil jadwal servis" width="860">

**Mobile** (tabel berubah menjadi kartu)

<img src="screenshots/mobile.png" alt="Tampilan mobile: kartu komponen dengan sisa jarak, perkiraan tanggal, dan status" width="300">

## Masalah & pengguna

Pengendara motor harian, pengemudi ojek online, dan kurir sering lupa kapan terakhir mengganti oli, filter, atau kampas rem. Jadwal servis punya dua ukuran sekaligus — jarak tempuh dan waktu — sehingga sulit dipantau:

- Servis telat membuat mesin cepat aus.
- Servis terlalu cepat memboroskan uang.

Aplikasi ini menghitung sisa jarak **dan** sisa waktu untuk setiap komponen, lalu menampilkan mana yang paling cepat jatuh tempo beserta penyebabnya.

## Fitur utama

- **Jadwal servis otomatis** dari odometer, rata-rata km per hari, dan riwayat servis tiap komponen.
- **Dua ukuran sekaligus**: sisa jarak (`km terakhir + interval km − odometer`) dan sisa waktu (`tanggal terakhir + interval bulan`). Yang paling cepat tiba dipakai, penyebabnya dicatat (jarak tempuh / waktu).
- **Status berwarna**: Terlambat (< 0 hari), Segera (0–7 hari), Bulan ini (8–30 hari), Aman (> 30 hari).
- **Ringkasan** jumlah komponen jatuh tempo dalam 30 hari dan total perkiraan biayanya.
- **Tabel terurut** dari yang paling mendesak: interval, penyebab, sisa jarak, perkiraan tanggal format Indonesia (mis. `18 Des 2026`), "X hari lagi"/"X hari lalu", dan label status.
- **Validasi** dengan pesan galat per baris.
- **Data contoh** 6 komponen dengan odometer 48.250 km dan 45 km/hari; tanggal dihitung relatif terhadap hari ini lewat PHP agar demo selalu masuk akal. Tombol **Coba data contoh** (`?demo=1`) langsung menampilkan hasil.
- **Tanggal "hari ini"** dapat diubah, default hari ini dengan zona waktu **Asia/Makassar**.
- Tampilan responsif (tabel berubah menjadi kartu di layar kecil) dan mendukung **mode gelap** lewat `prefers-color-scheme`.
- Semua output di-escape dengan `htmlspecialchars`; tidak bergantung pada ekstensi `mbstring`.

## Cara menjalankan

Butuh **PHP 7.4+** (diuji pada PHP 8.2). Letakkan terminal di folder ini, lalu:

```bash
php -S localhost:8000
```

Buka <http://localhost:8000>. Untuk demo instan: <http://localhost:8000/?demo=1>.

## Format komponen

Satu komponen per baris di textarea, dipisah titik koma:

```
Nama; Interval km; Interval bulan; Km terakhir servis; Tanggal terakhir servis; Biaya (opsional)
```

- **Nama** — wajib diisi.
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
