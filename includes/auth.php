<?php
/**
 * Autentikasi Session & Proteksi CSRF
 * TPScoredinates | Geospatial Waste Information System
 */

declare(strict_types=1);

/**
 * Memulai session PHP dengan konfigurasi cookie yang aman.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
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
    ];
}

/**
 * Melakukan login admin setelah kredensial diverifikasi.
 */
function login_admin(array $user): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id']       = (int)$user['id'];
    $_SESSION['admin_username'] = (string)$user['username'];
    $_SESSION['admin_nama']     = (string)$user['nama_lengkap'];
    $_SESSION['admin_foto']     = $user['foto'] ?? null;
    $_SESSION['csrf_token']     = bin2hex(random_bytes(32));
}

/**
 * Menghapus session login secara menyeluruh.
 */
function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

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
        header('Location: ' . $loginUrl);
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
