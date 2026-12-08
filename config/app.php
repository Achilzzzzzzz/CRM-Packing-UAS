<?php
/**
 * Konfigurasi Aplikasi, Session, Keamanan (CSRF, Auth, Role), dan Helper Umum
 * Anggota 1: Database, konfigurasi, authentication, dan integrasi
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

/**
 * Mencegah XSS dengan mengonversi karakter khusus HTML.
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan atau mengambil CSRF token dari session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Mengembalikan hidden input HTML berisi CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi CSRF token dari request POST.
 */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token tidak cocok). Silakan muat ulang halaman dan coba lagi.');
    }
}

/**
 * Mengecek apakah user sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

/**
 * Mengambil data user yang sedang login.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Mengecek apakah user memiliki role Admin.
 */
function is_admin(): bool
{
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

/**
 * Mengecek apakah user memiliki role Sales.
 */
function is_sales(): bool
{
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'sales';
}

/**
 * Mewajibkan login untuk mengakses halaman terproteksi.
 */
function require_login(string $loginPath = '../auth/login.php'): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses PackCRM.');
        header('Location: ' . $loginPath);
        exit;
    }
}

/**
 * Mewajibkan role Admin untuk fitur khusus Admin.
 */
function require_admin(string $redirectPath = '../dashboard/index.php'): void
{
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak. Fitur ini hanya tersedia untuk Admin.');
        header('Location: ' . $redirectPath);
        exit;
    }
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus flash message dari session.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format angka menjadi Rupiah (Rp 1.250.000).
 */
function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Format tanggal YYYY-MM-DD menjadi DD Mmm YYYY dalam Bahasa Indonesia.
 */
function format_tanggal(?string $dateStr): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

/**
 * Format datetime menjadi DD Mmm YYYY, HH:MM.
 */
function format_datetime(?string $dtStr): string
{
    if (empty($dtStr)) {
        return '-';
    }
    $ts = strtotime($dtStr);
    if ($ts === false) {
        return e($dtStr);
    }
    return format_tanggal($dtStr) . ', ' . date('H:i', $ts);
}

/**
 * Mengembalikan class badge Bootstrap/custom berdasarkan status.
 */
function badge_class(string $status): string
{
    $map = [
        // Pelanggan
        'Prospect'        => 'badge-soft-warning',
        'Customer'        => 'badge-soft-success',
        // Lead Pipeline
        'New'             => 'badge-soft-secondary',
        'Contacted'       => 'badge-soft-info',
        'Qualified'       => 'badge-soft-primary',
        'Won'             => 'badge-soft-success',
        'Lost'            => 'badge-soft-danger',
        // Prioritas
        'Rendah'          => 'badge-soft-secondary',
        'Sedang'          => 'badge-soft-warning',
        'Tinggi'          => 'badge-soft-danger',
        // Penawaran & Pesanan & Produksi
        'Draft'           => 'badge-soft-secondary',
        'Dikirim'         => 'badge-soft-info',
        'Disetujui'       => 'badge-soft-success',
        'Ditolak'         => 'badge-soft-danger',
        'Menunggu'        => 'badge-soft-warning',
        'Diproses'        => 'badge-soft-primary',
        'Selesai'         => 'badge-soft-success',
        'Dibatalkan'      => 'badge-soft-danger',
        'Desain'          => 'badge-soft-info',
        'Produksi'        => 'badge-soft-primary',
        'Quality Control' => 'badge-soft-purple',
        // Follow-up
        'Terjadwal'       => 'badge-soft-warning',
    ];

    return $map[$status] ?? 'badge-soft-secondary';
}

/**
 * Menghitung persentase progress bar produksi berdasarkan status_produksi.
 */
function produksi_progress(string $status): int
{
    $map = [
        'Menunggu'        => 15,
        'Desain'          => 35,
        'Produksi'        => 65,
        'Quality Control' => 85,
        'Selesai'         => 100,
    ];
    return $map[$status] ?? 10;
}

/**
 * Membuat kode/nomor dokumen otomatis berurutan (mis. QUO-202612-009).
 */
function generate_nomor_dokumen(PDO $pdo, string $table, string $column, string $prefix): string
{
    $ym = date('Ym');
    $likePrefix = $prefix . '-' . $ym . '-';
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$likePrefix . '%']);
    $last = $stmt->fetchColumn();

    $nextNum = 1;
    if ($last) {
        $parts = explode('-', $last);
        $lastNum = (int) end($parts);
        $nextNum = $lastNum + 1;
    }

    return $likePrefix . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
}
