<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Makassar');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const APP_TZ = 'Asia/Makassar';

/** Aturan batas (diuji dengan Boundary Value Analysis): nama komponen maksimal 30 karakter. */
const MAX_NAME_LENGTH = 30;

/** Hitung panjang teks dalam karakter (bukan byte), tanpa bergantung pada ekstensi mbstring. */
function textLength(string $text): int
{
    $count = preg_match_all('/./us', $text);
    return $count === false ? strlen($text) : $count;
}

/** Escape a value for HTML output. */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Parse a number. Accepts plain digits, comma decimals (45,5),
 * dot decimals (45.5) and Indonesian thousand separators (48.250 / 1.234.567).
 */
function parseNum(string $raw): ?float
{
    $raw = str_replace(' ', '', trim($raw));
    if ($raw === '') {
        return null;
    }
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $raw)) {
        // 55.000 or 48.250 or 1.234.567,50 -> dots are thousand separators
        return (float) str_replace(',', '.', str_replace('.', '', $raw));
    }
    if (preg_match('/^\d+(,\d+)?$/', $raw)) {
        return (float) str_replace(',', '.', $raw);
    }
    if (preg_match('/^\d+\.\d+$/', $raw)) {
        return (float) $raw;
    }
    return null;
}

/** Parse YYYY-MM-DD or DD/MM/YYYY into a midnight DateTimeImmutable. */
function parseDateFlexible(string $raw): ?DateTimeImmutable
{
    $raw = trim($raw);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
        $y = (int) $m[1];
        $mo = (int) $m[2];
        $d = (int) $m[3];
    } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
        $d = (int) $m[1];
        $mo = (int) $m[2];
        $y = (int) $m[3];
    } else {
        return null;
    }
    if (!checkdate($mo, $d, $y)) {
        return null;
    }
    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $mo, $d));
}

/** Add months without overflowing into the next month (31 Jan + 1 month = 28/29 Feb). */
function addMonthsClamped(DateTimeImmutable $date, int $months): DateTimeImmutable
{
    $y = (int) $date->format('Y');
    $m = (int) $date->format('n') + $months;
    $y += intdiv($m - 1, 12);
    $m = (($m - 1) % 12 + 12) % 12 + 1;
    $d = (int) $date->format('j');
    $lastDay = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
    $d = min($d, $lastDay);

    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
}

/** Signed number of days from $from to $to. */
function daysBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
{
    return (int) $from->diff($to)->format('%r%a');
}

const ID_MONTHS_SHORT = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

function formatTanggalId(DateTimeImmutable $date): string
{
    return $date->format('j') . ' '
        . ID_MONTHS_SHORT[(int) $date->format('n')] . ' '
        . $date->format('Y');
}

function formatRupiah(?float $amount): string
{
    if ($amount === null) {
        return '—';
    }
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatKm(float $km): string
{
    $rounded = round($km, 1);
    if (abs($rounded - round($rounded)) < 0.05) {
        return number_format((float) round($rounded), 0, ',', '.');
    }
    return number_format($rounded, 1, ',', '.');
}

function formatDays(int $days): string
{
    if ($days > 0) {
        return $days . ' hari lagi';
    }
    if ($days === 0) {
        return 'Hari ini';
    }
    return abs($days) . ' hari lalu';
}

function statusFor(int $days): array
{
    if ($days < 0) {
        return ['label' => 'Terlambat', 'class' => 'st-overdue'];
    }
    if ($days <= 7) {
        return ['label' => 'Segera', 'class' => 'st-soon'];
    }
    if ($days <= 30) {
        return ['label' => 'Bulan ini', 'class' => 'st-month'];
    }
    return ['label' => 'Aman', 'class' => 'st-safe'];
}

/**
 * Build demo form values relative to the given "today" so the demo always
 * shows a realistic mix of statuses.
 *
 * Per item: name, interval km, interval months, km since last service,
 * days since last service, cost.
 */
function demoForm(DateTimeImmutable $today): array
{
    $odometer = 48250;
    $kmPerDay = 45;
    $items = [
        ['Oli mesin', 3000, 3, 2750, 80, 55000],
        ['Oli gardan', 8000, 12, 8300, 300, 30000],
        ['Filter udara', 12000, 12, 11300, 270, 45000],
        ['Busi', 8000, 12, 5000, 340, 25000],
        ['Kampas rem depan', 10000, 0, 8800, 200, 85000],
        ['V-belt dan roller CVT', 15000, 24, 0, 20, 250000],
    ];

    $lines = [];
    foreach ($items as $item) {
        [$name, $intKm, $intMonth, $usedKm, $daysAgo, $cost] = $item;
        $lastDate = $today->modify('-' . $daysAgo . ' days');
        $lines[] = implode('; ', [
            $name,
            $intKm,
            $intMonth,
            $odometer - $usedKm,
            $lastDate->format('Y-m-d'),
            $cost,
        ]);
    }

    return [
        'odometer' => (string) $odometer,
        'km_per_day' => (string) $kmPerDay,
        'today' => $today->format('Y-m-d'),
        'components' => implode("\n", $lines),
    ];
}

/**
 * Parse and validate the component textarea.
 *
 * @return array{items: array<int, array<string, mixed>>, errors: array<int, string>}
 */
function parseComponents(
    string $text,
    float $odometer,
    DateTimeImmutable $today,
    float $kmPerDay
): array {
    $errors = [];
    $items = [];
    $lines = preg_split('/\r\n|\r|\n/', $text);
    $seen = 0;

    foreach ($lines as $index => $line) {
        $lineNo = $index + 1;
        if (trim($line) === '') {
            continue;
        }
        $seen++;
        $parts = array_map('trim', explode(';', $line));
        if (count($parts) < 5 || count($parts) > 6) {
            $errors[] = 'Baris ' . $lineNo . ': format harus 5 atau 6 kolom dipisah titik koma '
                . '(Nama; Interval km; Interval bulan; Km terakhir servis; Tanggal terakhir servis; Biaya).';
            continue;
        }

        $name = $parts[0];
        if ($name === '') {
            $errors[] = 'Baris ' . $lineNo . ': nama komponen tidak boleh kosong.';
            continue;
        }
        if (textLength($name) > MAX_NAME_LENGTH) {
            $errors[] = 'Baris ' . $lineNo . ': nama komponen maksimal ' . MAX_NAME_LENGTH
                . ' karakter (sekarang ' . textLength($name) . ' karakter).';
            continue;
        }

        $intKm = parseNum($parts[1]);
        $intMonth = parseNum($parts[2]);
        $lastKm = parseNum($parts[3]);
        $lastDate = parseDateFlexible($parts[4]);
        $costRaw = isset($parts[5]) ? $parts[5] : '';
        $lineOk = true;

        if ($intKm === null || $intKm < 0) {
            $errors[] = 'Baris ' . $lineNo . ': interval km harus berupa angka 0 atau lebih.';
            $lineOk = false;
        }
        if ($intMonth === null || $intMonth < 0) {
            $errors[] = 'Baris ' . $lineNo . ': interval bulan harus berupa angka 0 atau lebih.';
            $lineOk = false;
        }
        if ($intKm !== null && $intMonth !== null
            && (int) round($intKm) === 0 && (int) round($intMonth) === 0) {
            $errors[] = 'Baris ' . $lineNo . ': interval km dan interval bulan tidak boleh sama-sama 0.';
            $lineOk = false;
        }
        if ($lastKm === null || $lastKm < 0) {
            $errors[] = 'Baris ' . $lineNo . ': km terakhir servis harus berupa angka 0 atau lebih.';
            $lineOk = false;
        } elseif ($lastKm > $odometer) {
            $errors[] = 'Baris ' . $lineNo . ': km terakhir servis (' . formatKm($lastKm)
                . ' km) tidak boleh lebih besar dari odometer sekarang (' . formatKm($odometer) . ' km).';
            $lineOk = false;
        }
        if ($lastDate === null) {
            $errors[] = 'Baris ' . $lineNo . ': tanggal terakhir servis tidak valid. '
                . 'Gunakan YYYY-MM-DD atau DD/MM/YYYY.';
            $lineOk = false;
        } elseif ($lastDate > $today) {
            $errors[] = 'Baris ' . $lineNo . ': tanggal terakhir servis tidak boleh lebih baru dari hari ini.';
            $lineOk = false;
        }

        $cost = null;
        if ($costRaw !== '') {
            $cost = parseNum($costRaw);
            if ($cost === null || $cost < 0) {
                $errors[] = 'Baris ' . $lineNo . ': biaya harus berupa angka 0 atau lebih (boleh dikosongkan).';
                $lineOk = false;
            }
        }

        if (!$lineOk) {
            continue;
        }

        $intKm = (int) round((float) $intKm);
        $intMonth = (int) round((float) $intMonth);

        $remainingKm = null;
        $distanceDays = null;
        if ($intKm > 0) {
            $remainingKm = $lastKm + $intKm - $odometer;
            $distanceDays = (int) ceil($remainingKm / $kmPerDay);
        }

        $timeDue = null;
        $timeDays = null;
        if ($intMonth > 0) {
            $timeDue = addMonthsClamped($lastDate, $intMonth);
            $timeDays = daysBetween($today, $timeDue);
        }

        if ($distanceDays !== null && $timeDays !== null) {
            if ($distanceDays < $timeDays) {
                $days = $distanceDays;
                $cause = 'Jarak tempuh';
                $dueDate = $today->modify(($days >= 0 ? '+' : '') . $days . ' days');
            } elseif ($timeDays < $distanceDays) {
                $days = $timeDays;
                $cause = 'Waktu';
                $dueDate = $timeDue;
            } else {
                $days = $distanceDays;
                $cause = 'Jarak tempuh & waktu';
                $dueDate = $today->modify(($days >= 0 ? '+' : '') . $days . ' days');
            }
        } elseif ($distanceDays !== null) {
            $days = $distanceDays;
            $cause = 'Jarak tempuh';
            $dueDate = $today->modify(($days >= 0 ? '+' : '') . $days . ' days');
        } else {
            $days = $timeDays;
            $cause = 'Waktu';
            $dueDate = $timeDue;
        }

        $items[] = [
            'name' => $name,
            'int_km' => $intKm,
            'int_month' => $intMonth,
            'last_km' => $lastKm,
            'last_date' => $lastDate,
            'cost' => $cost,
            'remaining_km' => $remainingKm,
            'distance_days' => $distanceDays,
            'time_days' => $timeDays,
            'time_due' => $timeDue,
            'days' => (int) $days,
            'cause' => $cause,
            'due_date' => $dueDate,
            'status' => statusFor((int) $days),
        ];
    }

    if ($seen === 0) {
        $errors[] = 'Daftar komponen masih kosong. Isi minimal satu komponen.';
    }

    usort($items, static function (array $a, array $b): int {
        if ($a['days'] === $b['days']) {
            return strcmp($a['name'], $b['name']);
        }
        return $a['days'] <=> $b['days'];
    });

    return ['items' => $items, 'errors' => $errors];
}

/** Count components due within 30 days and add up their estimated costs. */
function summarize(array $items): array
{
    $dueCount = 0;
    $overdueCount = 0;
    $totalCost = 0.0;
    $missingCost = 0;

    foreach ($items as $item) {
        if ($item['days'] <= 30) {
            $dueCount++;
            if ($item['days'] < 0) {
                $overdueCount++;
            }
            if ($item['cost'] !== null) {
                $totalCost += $item['cost'];
            } else {
                $missingCost++;
            }
        }
    }

    return [
        'due' => $dueCount,
        'overdue' => $overdueCount,
        'total_cost' => $totalCost,
        'missing_cost' => $missingCost,
    ];
}

/**
 * Fitur 2 — Catat servis selesai.
 * Perbarui baris komponen $doneName: km terakhir = odometer sekarang,
 * tanggal terakhir = hari ini. Baris lain tidak diubah.
 */
function markComponentDone(string $text, string $doneName, float $odometer, DateTimeImmutable $today): ?string
{
    $lines = preg_split('/\r\n|\r|\n/', $text);
    $found = false;
    foreach ($lines as $i => $line) {
        if (trim($line) === '') {
            continue;
        }
        $parts = array_map('trim', explode(';', $line));
        if (count($parts) >= 5 && $parts[0] === $doneName) {
            $parts[3] = (string) (int) round($odometer);
            $parts[4] = $today->format('Y-m-d');
            $lines[$i] = implode('; ', $parts);
            $found = true;
        }
    }
    return $found ? implode("\n", $lines) : null;
}

/** Fitur 3 (bagian ekspor) — kirim jadwal sebagai berkas CSV lalu berhenti. */
function exportCsv(array $items): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="jadwal-servis-motor.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
    fputcsv($out, ['Komponen', 'Interval km', 'Interval bulan', 'Servis terakhir (km)',
        'Servis terakhir (tanggal)', 'Sisa jarak (km)', 'Perkiraan tanggal servis',
        'Sisa hari', 'Penyebab', 'Status', 'Perkiraan biaya (Rp)'], ';', '"', '\\');
    foreach ($items as $item) {
        fputcsv($out, [
            $item['name'],
            $item['int_km'],
            $item['int_month'],
            (int) round((float) $item['last_km']),
            $item['last_date']->format('Y-m-d'),
            $item['remaining_km'] === null ? '' : (int) round((float) $item['remaining_km']),
            $item['due_date']->format('Y-m-d'),
            $item['days'],
            $item['cause'],
            $item['status']['label'],
            $item['cost'] === null ? '' : (int) round((float) $item['cost']),
        ], ';', '"', '\\');
    }
    fclose($out);
    exit;
}

/* ------------------------------------------------------------------ */
/* Request handling                                                    */
/* ------------------------------------------------------------------ */

$isDemo = isset($_GET['demo']) && (string) $_GET['demo'] === '1'
    && $_SERVER['REQUEST_METHOD'] !== 'POST';
$today = new DateTimeImmutable('today', new DateTimeZone(APP_TZ));
$form = demoForm($today);
$items = [];
$errors = [];
$summary = null;
$showResults = false;
$notice = null;
$filterQ = '';
$filterStatus = '';
$displayItems = [];
$history = isset($_SESSION['history']) && is_array($_SESSION['history']) ? $_SESSION['history'] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isDemo = false;
    $form = [
        'odometer' => isset($_POST['odometer']) && is_string($_POST['odometer']) ? trim($_POST['odometer']) : '',
        'km_per_day' => isset($_POST['km_per_day']) && is_string($_POST['km_per_day']) ? trim($_POST['km_per_day']) : '',
        'today' => isset($_POST['today']) && is_string($_POST['today']) ? trim($_POST['today']) : '',
        'components' => isset($_POST['components']) && is_string($_POST['components']) ? trim($_POST['components']) : '',
    ];

    $todayInput = parseDateFlexible($form['today']);
    if ($todayInput === null) {
        $errors[] = 'Tanggal hari ini tidak valid. Gunakan format YYYY-MM-DD atau DD/MM/YYYY.';
    } else {
        $today = $todayInput;
    }

    $odometer = parseNum($form['odometer']);
    if ($odometer === null || $odometer < 0) {
        $errors[] = 'Odometer sekarang harus berupa angka 0 atau lebih (contoh: 48250).';
    }

    $kmPerDay = parseNum($form['km_per_day']);
    if ($kmPerDay === null || $kmPerDay <= 0) {
        $errors[] = 'Rata-rata km per hari harus berupa angka lebih dari 0 (contoh: 45).';
    }

    if ($form['components'] === '') {
        $errors[] = 'Daftar komponen masih kosong. Isi minimal satu baris komponen.';
    }

    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : 'hitung';
    $filterQ = isset($_POST['q']) && is_string($_POST['q']) ? trim($_POST['q']) : '';
    $filterStatus = isset($_POST['status']) && is_string($_POST['status']) ? trim($_POST['status']) : '';

    if ($action === 'hapus_riwayat') {
        $_SESSION['history'] = [];
        $history = [];
        $notice = 'Riwayat servis telah dihapus.';
    }

    if (!$errors) {
        $parsed = parseComponents($form['components'], (float) $odometer, $today, (float) $kmPerDay);
        $items = $parsed['items'];
        $errors = $parsed['errors'];

        if (!$errors && $action === 'selesai') {
            $doneName = isset($_POST['done_name']) && is_string($_POST['done_name']) ? trim($_POST['done_name']) : '';
            $updated = markComponentDone($form['components'], $doneName, (float) $odometer, $today);
            if ($updated !== null) {
                $form['components'] = $updated;
                $parsed = parseComponents($updated, (float) $odometer, $today, (float) $kmPerDay);
                $items = $parsed['items'];
                $errors = $parsed['errors'];
                $history[] = [
                    'name' => $doneName,
                    'date' => $today->format('Y-m-d'),
                    'km' => (int) round((float) $odometer),
                ];
                $_SESSION['history'] = $history;
                $notice = 'Servis "' . $doneName . '" dicatat selesai pada '
                    . formatTanggalId($today) . ' (' . formatKm((float) $odometer)
                    . ' km). Jadwal berikutnya sudah dihitung ulang.';
            }
        }

        if (!$errors && $action === 'export') {
            exportCsv($items);
        }

        if (!$errors) {
            $showResults = true;
            $summary = summarize($items);
        }
    }
} elseif ($isDemo) {
    $parsed = parseComponents(
        $form['components'],
        (float) parseNum($form['odometer']),
        $today,
        (float) parseNum($form['km_per_day'])
    );
    $items = $parsed['items'];
    $errors = $parsed['errors'];
    if (!$errors) {
        $showResults = true;
        $summary = summarize($items);
    }
}

$totalComponents = count($items);

// Fitur 3 (bagian cari/filter): saring tampilan tanpa mengubah ringkasan keseluruhan.
$displayItems = $items;
if ($filterQ !== '' || $filterStatus !== '') {
    $displayItems = array_values(array_filter($items, static function (array $item) use ($filterQ, $filterStatus): bool {
        if ($filterStatus !== '' && $item['status']['label'] !== $filterStatus) {
            return false;
        }
        if ($filterQ !== '' && stripos($item['name'], $filterQ) === false) {
            return false;
        }
        return true;
    }));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>Jadwal Servis Motor</title>
<style>
    :root {
        --bg: #f3f5f9;
        --panel: #ffffff;
        --panel-alt: #f8fafc;
        --text: #16202e;
        --muted: #5b6b7f;
        --line: #dde4ee;
        --accent: #0f6fde;
        --accent-ink: #ffffff;
        --accent-soft: #e7f0fd;
        --danger: #b3261e;
        --danger-bg: #fdecea;
        --warn: #8a5300;
        --warn-bg: #fff3cd;
        --info: #0b5aa5;
        --info-bg: #e3f0fd;
        --safe: #166b3a;
        --safe-bg: #e3f6ea;
        --shadow: 0 10px 30px rgba(17, 35, 58, .08);
        --radius: 14px;
    }
    @media (prefers-color-scheme: dark) {
        :root {
            --bg: #0d1420;
            --panel: #151f2e;
            --panel-alt: #1b2738;
            --text: #e8eef7;
            --muted: #9fb0c4;
            --line: #29384c;
            --accent: #4d9bff;
            --accent-ink: #06121f;
            --accent-soft: #1b2f4a;
            --danger: #ff8a80;
            --danger-bg: #3d1d1d;
            --warn: #ffd166;
            --warn-bg: #3a2f12;
            --info: #8ec5ff;
            --info-bg: #162c45;
            --safe: #7fe0a4;
            --safe-bg: #153326;
            --shadow: 0 12px 34px rgba(0, 0, 0, .35);
        }
    }
    * { box-sizing: border-box; }
    html { -webkit-text-size-adjust: 100%; }
    body {
        margin: 0;
        padding: 28px 16px 56px;
        background: var(--bg);
        color: var(--text);
        font: 16px/1.55 "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
    }
    .wrap { max-width: 1080px; margin: 0 auto; }
    header.hero {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 18px;
    }
    header.hero h1 { margin: 0 0 4px; font-size: clamp(1.45rem, 3.4vw, 2rem); letter-spacing: -.02em; }
    header.hero p { margin: 0; color: var(--muted); max-width: 62ch; }
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 999px;
        background: var(--accent-soft);
        color: var(--accent);
        font-weight: 650;
        font-size: .85rem;
        white-space: nowrap;
    }
    .card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 22px;
    }
    .card + .card { margin-top: 18px; }
    h2 { margin: 0 0 4px; font-size: 1.12rem; letter-spacing: -.01em; }
    .hint { margin: 0 0 18px; color: var(--muted); font-size: .9rem; }
    .grid3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    label { display: block; font-weight: 600; font-size: .87rem; margin-bottom: 6px; }
    input, textarea, button { font: inherit; }
    input, textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--panel-alt);
        color: var(--text);
    }
    input:focus, textarea:focus {
        outline: 2px solid var(--accent);
        outline-offset: 1px;
        border-color: var(--accent);
    }
    textarea {
        min-height: 178px;
        resize: vertical;
        line-height: 1.6;
        font-family: ui-monospace, "Cascadia Mono", Consolas, "Courier New", monospace;
        font-size: .88rem;
        white-space: pre;
        overflow-wrap: normal;
        overflow-x: auto;
    }
    .field { margin-bottom: 14px; }
    .field:last-child { margin-bottom: 0; }
    .field .small { display: block; margin-top: 5px; color: var(--muted); font-size: .8rem; }
    .actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
    }
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 20px;
        border-radius: 10px;
        border: 1px solid transparent;
        font-weight: 650;
        cursor: pointer;
        text-decoration: none;
        transition: filter .15s ease, transform .05s ease;
    }
    .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--accent); color: var(--accent-ink); }
    .btn-secondary {
        background: var(--panel-alt);
        color: var(--text);
        border-color: var(--line);
    }
    .btn:hover { filter: brightness(1.06); }
    .note {
        display: flex;
        gap: 10px;
        margin-top: 16px;
        padding: 12px 14px;
        border-radius: 10px;
        background: var(--warn-bg);
        color: var(--warn);
        font-size: .88rem;
        border: 1px solid color-mix(in srgb, var(--warn) 28%, transparent);
    }
    .note b { font-weight: 700; }
    .errors {
        margin: 0 0 18px;
        padding: 16px 18px 16px 38px;
        border-radius: var(--radius);
        background: var(--danger-bg);
        color: var(--danger);
        border: 1px solid color-mix(in srgb, var(--danger) 30%, transparent);
    }
    .errors strong { display: block; margin-bottom: 6px; margin-left: -18px; }
    .errors li + li { margin-top: 4px; }
    .summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .stat {
        background: var(--panel-alt);
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 14px 16px;
    }
    .stat .k { color: var(--muted); font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 650; }
    .stat .v { font-size: 1.45rem; font-weight: 750; margin-top: 2px; letter-spacing: -.02em; }
    .stat .meta { color: var(--muted); font-size: .8rem; margin-top: 2px; }
    .table-wrap {
        overflow-x: auto;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--panel);
    }
    table { width: 100%; border-collapse: collapse; min-width: 640px; }
    caption {
        caption-side: top;
        text-align: left;
        padding: 12px 16px;
        color: var(--muted);
        font-size: .85rem;
        border-bottom: 1px solid var(--line);
        background: var(--panel-alt);
        border-radius: 12px 12px 0 0;
    }
    th, td { padding: 13px 16px; text-align: left; vertical-align: top; border-bottom: 1px solid var(--line); }
    th {
        font-size: .76rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: var(--muted);
        background: var(--panel-alt);
        white-space: nowrap;
    }
    tbody tr:last-child td { border-bottom: 0; }
    tbody tr:hover { background: color-mix(in srgb, var(--accent) 5%, transparent); }
    .comp-name { font-weight: 650; }
    .comp-meta { color: var(--muted); font-size: .81rem; margin-top: 3px; }
    .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .neg { color: var(--danger); font-weight: 650; }
    .pill {
        display: inline-block;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: .79rem;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .st-overdue { background: var(--danger-bg); color: var(--danger); }
    .st-soon { background: var(--warn-bg); color: var(--warn); }
    .st-month { background: var(--info-bg); color: var(--info); }
    .st-safe { background: var(--safe-bg); color: var(--safe); }
    .empty {
        padding: 28px 18px;
        text-align: center;
        color: var(--muted);
    }
    .empty strong { display: block; color: var(--text); margin-bottom: 4px; }
    footer { margin-top: 22px; color: var(--muted); font-size: .82rem; text-align: center; }
    .legend { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .notice {
        margin: 0 0 18px; padding: 14px 16px; border-radius: var(--radius);
        background: var(--safe-bg); color: var(--safe);
        border: 1px solid color-mix(in srgb, var(--safe) 30%, transparent);
        font-size: .92rem;
    }
    .features { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 18px; padding: 0; list-style: none; }
    .features li {
        padding: 6px 12px; border-radius: 999px; font-size: .82rem; font-weight: 600;
        background: var(--accent-soft); color: var(--accent);
    }
    .toolbar {
        display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: 16px;
    }
    .toolbar .grow { flex: 1 1 220px; }
    .toolbar select {
        width: 100%; padding: 10px 12px; border: 1px solid var(--line);
        border-radius: 10px; background: var(--panel-alt); color: var(--text); font: inherit;
    }
    .btn-small { padding: 7px 13px; font-size: .84rem; border-radius: 8px; }
    .history-list { margin: 0; padding-left: 20px; }
    .history-list li + li { margin-top: 4px; }
    @media (max-width: 760px) {
        body { padding: 18px 12px 40px; }
        .card { padding: 16px; }
        .grid3 { grid-template-columns: 1fr; }
        table { min-width: 0; }
        caption { display: block; }
        thead { display: none; }
        table, tbody, tr, td { display: block; width: 100%; }
        tr {
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
        }
        tr:last-child { border-bottom: 0; }
        td {
            border: 0;
            padding: 3px 0;
            display: grid;
            grid-template-columns: 132px 1fr;
            gap: 10px;
            align-items: baseline;
        }
        td::before {
            content: attr(data-label);
            color: var(--muted);
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-weight: 650;
        }
        td.comp { display: block; font-size: 1.02rem; }
        td.comp::before { display: none; }
        .actions .btn { flex: 1 1 100%; }
    }
</style>
</head>
<body>
<div class="wrap">

    <header class="hero">
        <div>
            <h1>Jadwal Servis Motor</h1>
            <p>Pantau jatuh tempo servis berdasarkan jarak tempuh sekaligus waktu, supaya mesin tidak aus karena telat dan dompet tidak boros karena terlalu cepat.</p>
        </div>
        <span class="badge">Tanpa database · Tanpa login</span>
    </header>

    <ul class="features">
        <li>1 · Jadwal servis otomatis</li>
        <li>2 · Catat servis selesai + riwayat</li>
        <li>3 · Cari/filter status + ekspor CSV</li>
    </ul>

    <?php if ($notice): ?>
        <div class="notice" role="status"><?= h($notice) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>Data motor &amp; komponen</h2>
        <p class="hint">Satu komponen per baris: <b>Nama; Interval km; Interval bulan; Km terakhir servis; Tanggal terakhir servis; Biaya (opsional)</b>. Nama komponen maksimal <b>30 karakter</b>. Isi 0 pada interval yang tidak dipakai. Tanggal boleh <code>YYYY-MM-DD</code> atau <code>DD/MM/YYYY</code>.</p>

        <?php if ($errors): ?>
            <div class="errors" role="alert">
                <strong>Periksa kembali isian berikut:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= h($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php" novalidate>
            <div class="grid3">
                <div class="field">
                    <label for="odometer">Odometer sekarang (km)</label>
                    <input type="text" inputmode="numeric" id="odometer" name="odometer"
                           value="<?= h($form['odometer']) ?>" placeholder="48250" required>
                </div>
                <div class="field">
                    <label for="km_per_day">Rata-rata km per hari</label>
                    <input type="text" inputmode="decimal" id="km_per_day" name="km_per_day"
                           value="<?= h($form['km_per_day']) ?>" placeholder="45" required>
                </div>
                <div class="field">
                    <label for="today">Tanggal hari ini</label>
                    <input type="text" id="today" name="today"
                           value="<?= h($form['today']) ?>" placeholder="2026-12-12" required>
                    <span class="small">Zona waktu Asia/Makassar (WITA). Format YYYY-MM-DD atau DD/MM/YYYY.</span>
                </div>
            </div>

            <div class="field">
                <label for="components">Daftar komponen</label>
                <textarea id="components" name="components" spellcheck="false" required><?= h($form['components']) ?></textarea>
                <span class="small">Biaya boleh dikosongkan. Contoh: <code>Oli mesin; 3000; 3; 45500; 2026-09-23; 55000</code></span>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Hitung jadwal servis</button>
                <a class="btn btn-secondary" href="index.php?demo=1">Coba data contoh</a>
            </div>
        </form>

        <div class="note">
            <span aria-hidden="true">ℹ️</span>
            <span><b>Catatan:</b> interval pada data contoh hanya contoh umum. Sesuaikan dengan buku manual motor Anda, karena setiap model bisa berbeda.</span>
        </div>
    </section>

    <?php if ($showResults): ?>
        <section class="card" id="hasil">
            <h2>Hasil jadwal servis</h2>
            <p class="hint">
                Dihitung per <?= h(formatTanggalId($today)) ?> ·
                odometer <?= h(formatKm((float) $form['odometer'])) ?> km ·
                rata-rata <?= h(formatKm((float) $form['km_per_day'])) ?> km/hari
            </p>

            <div class="summary">
                <div class="stat">
                    <div class="k">Jatuh tempo ≤ 30 hari</div>
                    <div class="v"><?= h($summary['due']) ?> komponen</div>
                    <div class="meta">dari total <?= h($totalComponents) ?> komponen</div>
                </div>
                <div class="stat">
                    <div class="k">Perkiraan biaya</div>
                    <div class="v"><?= h(formatRupiah($summary['total_cost'])) ?></div>
                    <div class="meta">
                        <?php if ($summary['missing_cost'] > 0): ?>
                            <?= h($summary['missing_cost']) ?> komponen belum diisi biayanya
                        <?php else: ?>
                            untuk komponen yang jatuh tempo
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat">
                    <div class="k">Sudah terlambat</div>
                    <div class="v"><?= h($summary['overdue']) ?> komponen</div>
                    <div class="meta"><?= $summary['overdue'] > 0 ? 'segera lakukan servis' : 'semua masih terjadwal' ?></div>
                </div>
            </div>

            <form method="post" action="index.php" class="toolbar">
                <input type="hidden" name="odometer" value="<?= h($form['odometer']) ?>">
                <input type="hidden" name="km_per_day" value="<?= h($form['km_per_day']) ?>">
                <input type="hidden" name="today" value="<?= h($form['today']) ?>">
                <input type="hidden" name="components" value="<?= h($form['components']) ?>">
                <div class="grow">
                    <label for="q">Cari komponen</label>
                    <input type="text" id="q" name="q" value="<?= h($filterQ) ?>" placeholder="mis. oli">
                </div>
                <div>
                    <label for="status">Filter status</label>
                    <select id="status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach (['Terlambat', 'Segera', 'Bulan ini', 'Aman'] as $st): ?>
                            <option value="<?= h($st) ?>"<?= $filterStatus === $st ? ' selected' : '' ?>><?= h($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="action" value="filter" class="btn btn-secondary">Terapkan</button>
                <button type="submit" name="action" value="export" class="btn btn-secondary">Ekspor CSV</button>
            </form>

            <?php if ($displayItems): ?>
                <div class="table-wrap">
                    <table>
                        <caption>Diurutkan dari yang paling mendesak. “Sisa jarak” negatif berarti sudah melewati batas km.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Komponen</th>
                                <th scope="col">Sisa jarak</th>
                                <th scope="col">Perkiraan tanggal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($displayItems as $item): ?>
                            <tr>
                                <td class="comp" data-label="Komponen">
                                    <div class="comp-name"><?= h($item['name']) ?></div>
                                    <div class="comp-meta">
                                        Interval:
                                        <?php if ($item['int_km'] > 0): ?>
                                            <?= h(formatKm((float) $item['int_km'])) ?> km
                                        <?php endif; ?>
                                        <?php if ($item['int_km'] > 0 && $item['int_month'] > 0): ?> · <?php endif; ?>
                                        <?php if ($item['int_month'] > 0): ?>
                                            <?= h($item['int_month']) ?> bulan
                                        <?php endif; ?>
                                    </div>
                                    <div class="comp-meta">
                                        Penyebab: <?= h($item['cause']) ?> ·
                                        servis terakhir <?= h($item['last_date']->format('d/m/Y')) ?>
                                        (<?= h(formatKm((float) $item['last_km'])) ?> km)
                                    </div>
                                </td>
                                <td class="num<?= $item['remaining_km'] !== null && $item['remaining_km'] < 0 ? ' neg' : '' ?>" data-label="Sisa jarak">
                                    <?php if ($item['remaining_km'] === null): ?>
                                        —
                                    <?php else: ?>
                                        <?= h(formatKm((float) $item['remaining_km'])) ?> km
                                    <?php endif; ?>
                                </td>
                                <td data-label="Perkiraan tanggal">
                                    <div class="num"><?= h(formatTanggalId($item['due_date'])) ?></div>
                                    <div class="comp-meta"><?= h(formatDays((int) $item['days'])) ?></div>
                                </td>
                                <td data-label="Status">
                                    <span class="pill <?= h($item['status']['class']) ?>"><?= h($item['status']['label']) ?></span>
                                </td>
                                <td data-label="Aksi">
                                    <form method="post" action="index.php">
                                        <input type="hidden" name="odometer" value="<?= h($form['odometer']) ?>">
                                        <input type="hidden" name="km_per_day" value="<?= h($form['km_per_day']) ?>">
                                        <input type="hidden" name="today" value="<?= h($form['today']) ?>">
                                        <input type="hidden" name="components" value="<?= h($form['components']) ?>">
                                        <input type="hidden" name="done_name" value="<?= h($item['name']) ?>">
                                        <button type="submit" name="action" value="selesai" class="btn btn-secondary btn-small">✓ Servis selesai</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="legend">
                    <span class="pill st-overdue">Terlambat</span>
                    <span class="pill st-soon">Segera (0–7 hari)</span>
                    <span class="pill st-month">Bulan ini (8–30 hari)</span>
                    <span class="pill st-safe">Aman (&gt;30 hari)</span>
                </div>
            <?php else: ?>
                <div class="empty">
                    <strong>Tidak ada komponen yang cocok.</strong>
                    Ubah kata kunci/status filter, atau lengkapi daftar komponen lalu tekan “Hitung jadwal servis”.
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="card">
            <div class="empty">
                <strong>Hasil akan muncul di sini.</strong>
                Isi data di atas lalu tekan “Hitung jadwal servis”, atau klik “Coba data contoh” untuk melihat demo lengkap dengan 6 komponen.
            </div>
        </section>
    <?php endif; ?>

    <?php if ($history): ?>
        <section class="card">
            <h2>Riwayat servis</h2>
            <p class="hint">Tercatat dari tombol “✓ Servis selesai” selama sesi browser ini (tanpa login, tanpa database).</p>
            <ul class="history-list">
                <?php foreach (array_reverse($history) as $entry): ?>
                    <li><b><?= h($entry['name']) ?></b> — <?= h(formatTanggalId(parseDateFlexible($entry['date']))) ?> pada <?= h(formatKm((float) $entry['km'])) ?> km</li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="index.php" class="actions">
                <input type="hidden" name="odometer" value="<?= h($form['odometer']) ?>">
                <input type="hidden" name="km_per_day" value="<?= h($form['km_per_day']) ?>">
                <input type="hidden" name="today" value="<?= h($form['today']) ?>">
                <input type="hidden" name="components" value="<?= h($form['components']) ?>">
                <button type="submit" name="action" value="hapus_riwayat" class="btn btn-secondary btn-small">Hapus riwayat</button>
            </form>
        </section>
    <?php endif; ?>

    <footer>
        Jadwal Servis Motor · PHP <?= h(PHP_VERSION) ?> · Zona waktu Asia/Makassar · Semua input di-escape saat ditampilkan.
    </footer>
</div>
</body>
</html>
