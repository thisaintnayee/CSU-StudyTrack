<?php

// Include before output on the HTTPS site.
const ST_COOKIE = '__Host-studytrack_remember';

function st_start() {
    session_start([
        'use_strict_mode' => 1, 'use_only_cookies' => 1,
        'cookie_secure' => 1, 'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax', 'cookie_path' => '/', 'cookie_lifetime' => 0
    ]);
}

function st_sign_in($user) {
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session unavailable');
    }
    $_SESSION = [
        'user_id' => (int)$user['user_id'], 'full_name' => $user['full_name'],
        'email' => $user['email'], 'username' => $user['username'],
        'role' => $user['role'], 'logged_in' => true, 'login_time' => time()
    ];
}

function st_cookie($token, $expiry) {
    if (!setcookie(ST_COOKIE, $token, [
        'expires' => $expiry, 'path' => '/', 'secure' => true,
        'httponly' => true, 'samesite' => 'Lax'
    ])) {
        throw new RuntimeException('Cookie unavailable');
    }
}

function st_token() {
    $value = $_COOKIE[ST_COOKIE] ?? '';
    return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) ? $value : '';
}

function st_revoke($conn) {
    $token = st_token();
    if ($token === '') return;
    $digest = hash('sha256', $token);
    $stmt = $conn->prepare('DELETE FROM studytrack_remember WHERE token_hash=?');
    $stmt->bind_param('s', $digest);
    $stmt->execute();
    $stmt->close();
}

function st_issue($conn, $user) {
    $conn->query('DELETE FROM studytrack_remember WHERE expires_at <= UNIX_TIMESTAMP() LIMIT 200');
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $binding = hash_hmac('sha256', $user['password_hash'], $token);
    $expires = time() + 30 * 86400;
    $stmt = $conn->prepare('INSERT INTO studytrack_remember
        (token_hash,user_id,password_binding,expires_at) VALUES (?,?,?,?)');
    $stmt->bind_param('sisi', $digest, $user['user_id'], $binding, $expires);
    $stmt->execute();
    $stmt->close();
    st_cookie($token, $expires);
}


st_start();

function st_redirect($message = '') {
    if ($message !== '') $_SESSION['error'] = $message;
    header('Location: ' . (isset($_SESSION['user_id']) ? 'dashboard.php' : 'index.php'), true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_SESSION['user_id'])) st_redirect();
if (!isset($_SESSION['login_csrf']) || !is_string($_POST['login_csrf'] ?? null)
    || !hash_equals($_SESSION['login_csrf'], $_POST['login_csrf'])) {
    st_redirect('Please reload the login page and try again.');
}
$identifier = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$submittedPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
if ($identifier === '' || $submittedPassword === '') st_redirect('Please enter your email or username and password.');
if (strlen($identifier) > 150) st_redirect('Invalid email or username.');

try {
    // Keep database credentials separate from the submitted login fields.
    $conn = (static function () {
        require __DIR__ . '/config/database.php';
        return $conn;
    })();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $stmt = $conn->prepare('SELECT user_id,full_name,email,username,password_hash,role
        FROM users WHERE email=? OR username=? LIMIT 2');
    $stmt->bind_param('ss', $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->num_rows === 1 ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$user || !password_verify($submittedPassword, $user['password_hash'])) {
        st_redirect('Invalid email, username, or password.');
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $new = password_hash($submittedPassword, PASSWORD_DEFAULT);
        if (!$new) throw new RuntimeException('Hash unavailable');
        $stmt = $conn->prepare('UPDATE users SET password_hash=? WHERE user_id=? AND password_hash=?');
        $stmt->bind_param('sis', $new, $user['user_id'], $user['password_hash']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) st_redirect('Please try signing in again.');
        $stmt->close();
        $user['password_hash'] = $new;
    }
    st_sign_in($user);
} catch (Throwable $error) {
    error_log('StudyTrack sign-in failed: ' . $error->getCode());
    $_SESSION = [];
    st_redirect('Unable to log in at the moment. Please try again.');
}

try {
    if (isset($_COOKIE[ST_COOKIE])) st_cookie('', 1);
    st_revoke($conn);
    if (($_POST['remember_me'] ?? '') === '1') st_issue($conn, $user);
} catch (Throwable $error) {
    error_log('StudyTrack remember failed: ' . $error->getCode());
    $_SESSION['remember_warning'] = 'Remember me was unavailable. Please sign in again next time.';
}
st_redirect();
