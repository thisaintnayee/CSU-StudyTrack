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


st_start();
st_cookie('', 1);
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', 1, $p['path'], $p['domain'], true, true);
session_destroy();
if (st_token() !== '') {
    try {
        require __DIR__ . '/config/database.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        st_revoke($conn);
    } catch (Throwable $error) {
        error_log('StudyTrack token revocation failed: ' . $error->getCode());
        http_response_code(503);
        exit('Local sign-out complete. Server revocation failed. Please contact the site administrator.');
    }
}
header('Location: index.php', true, 303);
exit;
