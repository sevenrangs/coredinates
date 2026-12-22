<?php
/**
 * Autentikasi Session & Proteksi CSRF
 * TPScoredinates | Geospatial Waste Information System
 * - Localhost: Menggunakan PHP native session.
 * - Vercel Serverless: Menggunakan signed HttpOnly cookie session agar login stabil lintas invocation.
 */

declare(strict_types=1);

function is_vercel_runtime(): bool
{
    return getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;
}

function tps_session_secret(): string
{
    $envSecret = getenv('SESSION_SECRET') ?: (getenv('DATABASE_URL') ?: (getenv('VERCEL_PROJECT_ID') ?: 'tpscoredinates-banjarmasin-wgs84'));
    return hash('sha256', 'tps-sess-v1|' . $envSecret, true);
}

function tps_load_cookie_session(): void
{
    $raw = $_COOKIE['TPSCOREDINATES_DATA'] ?? '';
    if (!is_string($raw) || $raw === '' || strpos($raw, '.') === false) {
        $_SESSION = [];
        return;
    }
    [$payloadB64, $sig] = explode('.', $raw, 2);
    $expected = hash_hmac('sha256', $payloadB64, tps_session_secret());
    if (!hash_equals($expected, $sig)) {
        $_SESSION = [];
        return;
    }
    $json = base64_decode(strtr($payloadB64, '-_', '+/'), true);
    $decoded = is_string($json) ? json_decode($json, true) : null;
    $_SESSION = is_array($decoded) ? $decoded : [];
}

function tps_persist_cookie_session(): void
{
    if (!is_vercel_runtime() || headers_sent()) {
        return;
    }
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    if (empty($_SESSION)) {
        setcookie('TPSCOREDINATES_DATA', '', [
            'expires'  => time() - 42000,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE['TPSCOREDINATES_DATA']);
        return;
    }
    $json = json_encode($_SESSION, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $payloadB64 = rtrim(strtr(base64_encode($json ?: '{}'), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $payloadB64, tps_session_secret());
    $cookieVal = $payloadB64 . '.' . $sig;
    setcookie('TPSCOREDINATES_DATA', $cookieVal, [
        'expires'  => time() + 86400 * 7,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['TPSCOREDINATES_DATA'] = $cookieVal;
}

/**
 * Memulai session PHP dengan konfigurasi cookie yang aman.
 */
function start_secure_session(): void
{
    static $cookieLoaded = false;

    if (is_vercel_runtime()) {
        if (!$cookieLoaded) {
            tps_load_cookie_session();
            $cookieLoaded = true;
            register_shutdown_function(static function (): void {
                tps_persist_cookie_session();
            });
        }
        return;
    }

    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        );

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('TPSCOREDINATES_SESSID');
        session_start();
    }
}

/**
 * Menghasilkan atau mengambil token CSRF untuk session aktif.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        tps_persist_cookie_session();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF untuk form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Memverifikasi token CSRF dari body POST, header X-CSRF-Token, atau payload JSON.
 */
function verify_csrf(?string $token = null): bool
{
    start_secure_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '') {
        return false;
    }

    if ($token === null) {
        $token = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';
    }

    return is_string($token) && $token !== '' && hash_equals($sessionToken, $token);
}

/**
 * Mengecek apakah admin sedang login.
 */
function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Mengambil data admin yang sedang login dari session.
 */
function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'           => (int)$_SESSION['admin_id'],
        'username'     => (string)$_SESSION['admin_username'],
        'nama_lengkap' => (string)($_SESSION['admin_nama'] ?? 'Admin'),
        'foto'         => $_SESSION['admin_foto'] ?? null,
        'role'         => (string)($_SESSION['admin_role'] ?? 'admin'),
    ];
}

/**
 * Mengecek apakah akun yang login berstatus Read-Only (bukan admin penuh).
 */
function is_admin_readonly(): bool
{
    if (!is_admin_logged_in()) {
        return false;
    }
    return (string)($_SESSION['admin_role'] ?? 'admin') !== 'admin';
}

/**
 * Mengecek apakah akun yang login berhak melakukan operasi tulis/CRUD.
 */
function can_write_data(): bool
{
    return is_admin_logged_in() && !is_admin_readonly();
}

/**
 * Melakukan login admin setelah kredensial diverifikasi.
 */
function login_admin(array $user): void
{
    start_secure_session();
    if (!is_vercel_runtime() && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['admin_id']       = (int)$user['id'];
    $_SESSION['admin_username'] = (string)$user['username'];
    $_SESSION['admin_nama']     = (string)$user['nama_lengkap'];
    $_SESSION['admin_foto']     = $user['foto'] ?? null;
    $_SESSION['admin_role']     = (string)($user['role'] ?? 'admin');
    $_SESSION['csrf_token']     = bin2hex(random_bytes(32));
    tps_persist_cookie_session();
}

/**
 * Menghapus session login secara menyeluruh.
 */
function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

    if (is_vercel_runtime()) {
        tps_persist_cookie_session();
        return;
    }

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Mewajibkan login untuk halaman admin (redirect ke login.php).
 */
function require_admin_login(string $loginUrl = '../login.php'): void
{
    if (!is_admin_logged_in()) {
        start_secure_session();
        $_SESSION['flash_message'] = [
            'type' => 'warning',
            'text' => 'Silakan login terlebih dahulu untuk mengakses halaman Admin.'
        ];
        tps_persist_cookie_session();
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Mewajibkan hak akses tulis (CRUD) untuk form admin; akun Read-Only ditolak.
 */
function require_write_permission(string $redirectUrl = 'dashboard.php'): void
{
    require_admin_login();
    if (!can_write_data()) {
        start_secure_session();
        $_SESSION['flash_message'] = [
            'type' => 'warning',
            'text' => 'Akses ditolak. Akun pengujian (Read-Only) tidak diizinkan menambah, mengubah, atau menghapus data.',
        ];
        tps_persist_cookie_session();
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Mewajibkan login untuk endpoint API admin (mengembalikan JSON 401).
 */
function require_admin_api(): void
{
    if (!is_admin_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Akses ditolak. Silakan login sebagai admin terlebih dahulu.'
        ]);
        exit;
    }
}

/**
 * Mewajibkan hak akses tulis (CRUD) untuk endpoint API tulis; akun Read-Only menerima HTTP 403.
 */
function require_write_api(): void
{
    require_admin_api();
    if (!can_write_data()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Akses ditolak. Akun pengujian (Read-Only) tidak diizinkan melakukan operasi CRUD.'
        ]);
        exit;
    }
}
