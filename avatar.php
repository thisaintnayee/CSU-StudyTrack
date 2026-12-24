<?php
// CSU StudyTrack. Only serve the current student's photo.
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

function avatarReply($code, $data) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
function avatarError($code, $message) {
    avatarReply($code, ['error' => $message]);
}
function avatarJpeg($file) {
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
        avatarError(503, 'JPEG processing needs PHP GD. Check the hosting settings.');
    }
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || $file['size'] > 524288) avatarError(400, 'Choose the photo again and retry.');
    $raw = file_get_contents($file['tmp_name']);
    $info = @getimagesizefromstring($raw);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] !== 384 || $info[1] !== 384)
        avatarError(422, 'Please use the photo editor to crop your photo.');
    $img = @imagecreatefromstring($raw);
    if (!$img) avatarError(422, 'This photo could not be read.');
    ob_start();
    $ok = imagejpeg($img, null, 90);
    $bytes = ob_get_clean();
    if (!$ok || !$bytes) avatarError(500, 'Could not prepare this photo.');
    return $bytes;
}

$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid < 1) avatarError(401, 'Please sign in again.');
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') avatarError(405, 'Unsupported request.');
if (empty($_SESSION['avatar_csrf'])) $_SESSION['avatar_csrf'] = bin2hex(random_bytes(32));
$key = $_SESSION['avatar_csrf'];
session_write_close();
if ($method === 'POST' && (!is_string($_POST['token'] ?? null) || !hash_equals($key, $_POST['token'])))
    avatarError(403, 'Reload the page and try again.');

try {
    $db = (static function () {
        require __DIR__ . '/config/database.php';
        return $conn;
    })();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $bytes = null;
    if ($method === 'GET') {
        $q = $db->prepare('SELECT photo FROM studytrack_avatars WHERE user_id=?');
        $q->bind_param('i', $uid);
        $q->execute();
        $q->bind_result($bytes);
        $q->fetch();
    } elseif (($_POST['action'] ?? '') === 'save') {
        $bytes = avatarJpeg($_FILES['photo'] ?? []);
        $q = $db->prepare('INSERT INTO studytrack_avatars (user_id, photo) VALUES (?,?) ON DUPLICATE KEY UPDATE photo=?');
        $q->bind_param('iss', $uid, $bytes, $bytes);
        $q->execute();
    } elseif (($_POST['action'] ?? '') === 'remove') {
        $q = $db->prepare('DELETE FROM studytrack_avatars WHERE user_id=?');
        $q->bind_param('i', $uid);
        $q->execute();
    } else avatarError(400, 'Choose Save or Remove.');
    $q->close();
    avatarReply(200, ['token' => $key, 'photo' => $bytes ? base64_encode($bytes) : null]);
} catch (Throwable $e) {
    error_log('StudyTrack photo error ' . $e->getCode());
    avatarError(500, 'Photo storage unavailable. Please check the StudyTrack photo table.');
}
