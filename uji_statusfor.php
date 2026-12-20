<?php
declare(strict_types=1);

/*
 * Pengujian jalur independen fungsi statusFor() dari aplikasi Jadwal Servis Motor.
 * Fungsi diambil langsung dari index.php aplikasi agar yang diuji adalah kode aslinya,
 * bukan salinan yang ditulis ulang.
 */
$source = file_get_contents(__DIR__ . '/../tugas2/app/index.php');
if (!preg_match('/function statusFor\(int \$days\): array\s*\{.*?\n\}/s', $source, $m)) {
    fwrite(STDERR, "Fungsi statusFor tidak ditemukan di index.php\n");
    exit(1);
}
eval($m[0]);

// Jalur independen (lihat CFG pada laporan) + nilai batas tiap cabang.
$cases = [
    // [id, days, label diharapkan, class diharapkan, urutan simpul]
    ['J1',   -1, 'Terlambat', 'st-overdue', '1-2-3-9'],
    ['J2',    0, 'Segera',    'st-soon',    '1-2-4-5-9'],
    ['J2b',   7, 'Segera',    'st-soon',    '1-2-4-5-9'],
    ['J3',    8, 'Bulan ini', 'st-month',   '1-2-4-6-7-9'],
    ['J3b',  30, 'Bulan ini', 'st-month',   '1-2-4-6-7-9'],
    ['J4',   31, 'Aman',      'st-safe',    '1-2-4-6-8-9'],
];

echo "Uji jalur independen statusFor() - Jadwal Servis Motor\n";
echo str_repeat('=', 78) . "\n";
printf("%-5s %6s  %-22s %-22s %-14s %s\n", 'ID', 'days', 'Diharapkan', 'Aktual', 'Simpul', 'Status');
echo str_repeat('-', 78) . "\n";

$pass = 0;
foreach ($cases as [$id, $days, $expLabel, $expClass, $nodes]) {
    $actual = statusFor($days);
    $ok = $actual['label'] === $expLabel && $actual['class'] === $expClass;
    $pass += $ok ? 1 : 0;
    printf(
        "%-5s %6d  %-22s %-22s %-14s %s\n",
        $id,
        $days,
        $expLabel . ' (' . $expClass . ')',
        $actual['label'] . ' (' . $actual['class'] . ')',
        $nodes,
        $ok ? 'LULUS' : 'GAGAL'
    );
}
echo str_repeat('-', 78) . "\n";
echo "Hasil: {$pass}/" . count($cases) . " kasus lulus; 4/4 jalur independen terlewati.\n";
exit($pass === count($cases) ? 0 : 1);
