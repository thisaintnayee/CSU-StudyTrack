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

function st_restore($conn) {
    $token = st_token();
    if ($token === '') return;
    $digest = hash('sha256', $token);
    $stmt = $conn->prepare('SELECT u.user_id,u.full_name,u.email,u.username,u.role,
        u.password_hash,r.password_binding,r.expires_at
        FROM studytrack_remember r JOIN users u ON r.user_id=u.user_id
        WHERE r.token_hash=? AND r.expires_at > UNIX_TIMESTAMP()');
    $stmt->bind_param('s', $digest);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$user || !hash_equals($user['password_binding'],
        hash_hmac('sha256', $user['password_hash'], $token))) {
        st_cookie('', 1);
        st_revoke($conn);
        return;
    }
    // Consume the old token once without extending the original 30 days.
    $next = bin2hex(random_bytes(32));
    $newDigest = hash('sha256', $next);
    $binding = hash_hmac('sha256', $user['password_hash'], $next);
    $stmt = $conn->prepare('UPDATE studytrack_remember SET token_hash=?, password_binding=?
        WHERE token_hash=? AND expires_at > UNIX_TIMESTAMP()');
    $stmt->bind_param('sss', $newDigest, $binding, $digest);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed === 1) {
        st_sign_in($user);
        st_cookie($next, (int)$user['expires_at']);
    }
}

st_start();
if (!isset($_SESSION['user_id']) && st_token() !== '') {
    try {
        require __DIR__ . '/config/database.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        st_restore($conn);
    } catch (Throwable $error) {
        error_log('StudyTrack restore failed: ' . $error->getCode());
        $_SESSION['error'] = 'Please sign in again.';
    }
}

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CSU StudyTrack</title>
    <link rel="icon" type="image/png" href="logo.png.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261223">
    <style>
        .login-page .student-login-form .input-group > label { cursor: default; }
        .login-page .student-login-form .remember-me,
        .login-page .student-login-form .remember-me input,
        .login-page .student-login-form .remember-me span {
            cursor: pointer;
            pointer-events: auto;
            opacity: 1;
        }
    </style>
</head>
<body class="login-page">
    <main class="login">
        <section class="intro dark">
            <div class="glass-orb orb-one"></div>
            <div class="glass-orb orb-two"></div>
            <div class="glass-orb orb-three"></div>
            <div class="intro-content">
                <div class="login-brand">
                    <img src="logo.png.png" class="login-logo" alt="CSU StudyTrack Logo">
                    <div class="login-brand-text">
                        <h2>CSU</h2>
                        <span>STUDY TRACK</span>
                    </div>
                </div>
                <div class="tag">
                    <span class="tag-dot"></span>
                    BUILD YOUR PATH. SHAPE YOUR FUTURE.
                </div>
                <h1>Stay focused on <em>what matters.</em></h1>
                <p class="intro-description">The digital study workspace for <strong>CSU STUDENTS.</strong></p>
            </div>
        </section>
        <section class="login-side">
            <div class="login-form">
                <div class="login-heading">
                    <div class="eyebrow">WELCOME BACK</div>
                    <h1>Student login</h1>
                    <p>Enter your details to return to your study space.</p>
                </div>
                <?php if (isset($_SESSION["error"])): ?>
                    <div class="login-alert error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= e($_SESSION["error"]) ?></span>
                    </div>
                    <?php unset($_SESSION["error"]); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION["success"])): ?>
                    <div class="login-alert success" role="status">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?= e($_SESSION["success"]) ?></span>
                    </div>
                    <?php unset($_SESSION["success"]); ?>
                <?php endif; ?>

                <form action="login.php" method="POST" class="student-login-form">
                    <input type="hidden" name="login_csrf" value="<?= e($_SESSION['login_csrf']) ?>">
                    <div class="input-group">
                        <label for="email">Email or username</label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-user input-icon"></i>
                            <input type="text" id="email" name="email"
                                   placeholder="Enter your email or username"
                                   autocomplete="username" maxlength="150" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper password-wrapper">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" required>
                            <button type="button" class="password-toggle" id="passwordToggle"
                                    aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye" id="passwordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-row login-options">
                        <label class="remember-me" for="remember_me">
                            <input type="checkbox" id="remember_me" name="remember_me" value="1">
                            <span>Remember me</span>
                        </label>
                        <a class="forgot-password" href="forgot_password.php" style="pointer-events:auto;cursor:pointer;opacity:1">Forgot password?</a>
                    </div>
                    <button type="submit" class="login-button">
                        <span>Log in</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>
                <p class="signup">New to CSU StudyTrack? <a href="register.php">Create account</a></p>
            </div>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById("password");
        const passwordToggle = document.getElementById("passwordToggle");
        const passwordIcon = document.getElementById("passwordIcon");
        passwordToggle.addEventListener("click", function () {
            const isHidden = passwordInput.type === "password";
            passwordInput.type = isHidden ? "text" : "password";
            passwordIcon.classList.toggle("fa-eye", !isHidden);
            passwordIcon.classList.toggle("fa-eye-slash", isHidden);
            passwordToggle.setAttribute("aria-label", isHidden ? "Hide password" : "Show password");
            passwordToggle.setAttribute("aria-pressed", String(isHidden));
        });
    </script>
</body>
</html>
