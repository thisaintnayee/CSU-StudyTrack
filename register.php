<?php

session_start();

require_once __DIR__ . "/config/database.php";

/* ==========================================
   CHECK EXISTING SESSION
========================================== */

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit();
}

/* ==========================================
   INITIALIZE VARIABLES
========================================== */

$error = "";

$full_name = "";
$username = "";
$email = "";

/* ==========================================
   ESCAPE HTML
========================================== */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* ==========================================
   CSRF PROTECTION
========================================== */

if (empty($_SESSION["register_token"])) {

    $_SESSION["register_token"] =
        bin2hex(random_bytes(32));

}

/* ==========================================
   REGISTRATION PROCESS
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");

    $username = strtolower(
        trim($_POST["username"] ?? "")
    );

    $email = strtolower(
        trim($_POST["email"] ?? "")
    );

    $password = $_POST["password"] ?? "";

    $confirm_password =
        $_POST["confirm_password"] ?? "";

    $token = $_POST["csrf_token"] ?? "";

    /* ======================================
       VALIDATE REGISTRATION INFORMATION
    ====================================== */

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["register_token"],
            $token
        )
    ) {

        $error = "Invalid request. Please try again.";

    } elseif (
        $full_name === "" ||
        strlen($full_name) > 100
    ) {

        $error = "Please enter a valid full name.";

    } elseif (
        !preg_match(
            "/^[a-zA-Z0-9_]{3,50}$/",
            $username
        )
    ) {

        $error =
            "Username must contain 3–50 letters, numbers, or underscores.";

    } elseif (
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Please enter a valid email address.";

    } elseif (
        !str_ends_with($email, "@carsu.edu.ph")
    ) {

        $error =
            "Only CSU institutional emails (@carsu.edu.ph) are allowed.";

    } elseif (strlen($password) < 8) {

        $error =
            "Password must have at least 8 characters.";

    } elseif (strlen($password) > 72) {

        $error =
            "Password must not exceed 72 bytes.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        try {

            /* ==================================
               CHECK EXISTING EMAIL OR USERNAME
            ================================== */

            $check_sql = "
                SELECT email, username
                FROM users
                WHERE email = ?
                   OR username = ?
            ";

            $check_stmt =
                $conn->prepare($check_sql);

            $check_stmt->bind_param(
                "ss",
                $email,
                $username
            );

            $check_stmt->execute();

            $result = $check_stmt->get_result();

            while ($existing = $result->fetch_assoc()) {

                if (
                    strcasecmp(
                        $existing["email"],
                        $email
                    ) === 0
                ) {

                    $error =
                        "Email is already registered.";

                    break;

                }

                if (
                    strcasecmp(
                        $existing["username"],
                        $username
                    ) === 0
                ) {

                    $error =
                        "Username is already taken.";

                    break;

                }

            }

            $check_stmt->close();

            /* ==================================
               CREATE NEW ACCOUNT
            ================================== */

            if ($error === "") {

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "
                    INSERT INTO users (
                        full_name,
                        username,
                        email,
                        password_hash,
                        role
                    )

                    VALUES (?, ?, ?, ?, 'student')
                ";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "ssss",
                    $full_name,
                    $username,
                    $email,
                    $password_hash
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    unset($_SESSION["register_token"]);

                    $_SESSION["success"] =
                        "Account created successfully! You may now log in.";

                    $conn->close();

                    header("Location: index.php");
                    exit();

                } else {

                    $error =
                        "Unable to create account.";

                    $stmt->close();

                }

            }

        } catch (mysqli_sql_exception $exception) {

            if ($exception->getCode() === 1062) {

                $error =
                    "Email or username is already registered.";

            } else {

                error_log(
                    "StudyTrack registration error: " .
                    $exception->getMessage()
                );

                $error =
                    "Unable to create account. Please try again.";

            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Register | CSU StudyTrack</title>

    <link
        rel="icon"
        type="image/png"
        href="logo.png.png"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >

</head>

<body class="login-page register-page">

    <main class="login">

        <!-- =================================
             LEFT INTRODUCTION PANEL
        ================================== -->

        <section class="intro dark">

            <!-- GLASS DECORATIONS -->

            <div class="glass-orb orb-one"></div>

            <div class="glass-orb orb-two"></div>

            <div class="glass-orb orb-three"></div>

            <div class="intro-content">

                <!-- CSU BRAND -->

                <div class="login-brand">

                    <img
                        src="logo.png.png"
                        class="login-logo"
                        alt="CSU StudyTrack Logo"
                    >

                    <div class="login-brand-text">

                        <h2>CSU</h2>

                        <span>STUDY TRACK</span>

                    </div>

                </div>

                <!-- TAGLINE -->

                <div class="tag">

                    <span class="tag-dot"></span>

                    BUILD YOUR PATH. SHAPE YOUR FUTURE.

                </div>

                <!-- MAIN HEADLINE -->

                <h1>

                    Start building

                    <em>your future.</em>

                </h1>

                <p class="intro-description">

                    The digital study workspace for

                    <strong>CSU STUDENTS.</strong>

                </p>

            </div>

        </section>

        <!-- =================================
             RIGHT REGISTRATION PANEL
        ================================== -->

        <section class="login-side">

            <div class="login-form register-form">

                <!-- REGISTRATION HEADING -->

                <div class="login-heading">

                    <div class="eyebrow">

                        GET STARTED

                    </div>

                    <h1>Create account</h1>

                    <p>

                        Join CSU StudyTrack and start
                        organizing your academic journey.

                    </p>

                </div>

                <!-- ERROR MESSAGE -->

                <?php if ($error !== ""): ?>

                    <div
                        class="login-alert error"
                        role="alert"
                    >

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <span>

                            <?= e($error) ?>

                        </span>

                    </div>

                <?php endif; ?>

                <!-- =================================
                     REGISTRATION FORM
                ================================== -->

                <form
                    method="POST"
                    action="register.php"
                    class="student-login-form registration-form"
                >

                    <!-- CSRF TOKEN -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION["register_token"]) ?>"
                    >

                    <!-- FULL NAME -->

                    <div class="input-group">

                        <label for="full_name">

                            Full name

                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-user input-icon"></i>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                placeholder="Enter your full name"
                                value="<?= e($full_name) ?>"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >

                        </div>

                    </div>

                    <!-- USERNAME -->

                    <div class="input-group">

                        <label for="username">

                            Username

                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-at input-icon"></i>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Choose a username"
                                value="<?= e($username) ?>"
                                minlength="3"
                                maxlength="50"
                                pattern="[a-zA-Z0-9_]{3,50}"
                                autocomplete="username"
                                required
                            >

                        </div>

                        <small class="register-helper">

                            Use letters, numbers, and underscores.

                        </small>

                    </div>

                    <!-- CSU INSTITUTIONAL EMAIL -->

                    <div class="input-group">

                        <label for="email">

                            CSU institutional email

                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-envelope input-icon"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="student@carsu.edu.ph"
                                value="<?= e($email) ?>"
                                maxlength="150"
                                autocomplete="email"
                                required
                            >

                        </div>

                        <small class="register-helper">

                            Only @carsu.edu.ph emails are accepted.

                        </small>

                    </div>

                    <!-- PASSWORD -->

                    <div class="input-group">

                        <label for="password">

                            Password

                        </label>

                        <div class="input-wrapper password-wrapper">

                            <i class="fa-solid fa-lock input-icon"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Create a password"
                                minlength="8"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="password"
                                aria-label="Show password"
                                aria-pressed="false"
                            >

                                <i class="fa-regular fa-eye"></i>

                            </button>

                        </div>

                        <small class="register-helper">

                            Use at least 8 characters.

                        </small>

                    </div>

                    <!-- CONFIRM PASSWORD -->

                    <div class="input-group">

                        <label for="confirm_password">

                            Confirm password

                        </label>

                        <div class="input-wrapper password-wrapper">

                            <i class="fa-solid fa-shield-halved input-icon"></i>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm your password"
                                minlength="8"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="confirm_password"
                                aria-label="Show password"
                                aria-pressed="false"
                            >

                                <i class="fa-regular fa-eye"></i>

                            </button>

                        </div>

                        <!-- PASSWORD MATCH MESSAGE -->

                        <small
                            id="passwordMatch"
                            class="password-match"
                            aria-live="polite"
                        ></small>

                    </div>

                    <!-- CREATE ACCOUNT BUTTON -->

                    <button
                        type="submit"
                        class="login-button"
                    >

                        <span>Create account</span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>

                </form>

                <!-- BACK TO LOGIN -->

                <p class="signup">

                    Already have an account?

                    <a href="index.php">

                        Log in

                    </a>

                </p>

            </div>

        </section>

    </main>

    <!-- =====================================
         REGISTRATION JAVASCRIPT
    ====================================== -->

    <script>

        /* SHOW AND HIDE PASSWORDS */

        const passwordToggles =
            document.querySelectorAll(".password-toggle");

        passwordToggles.forEach(function (button) {

            button.addEventListener("click", function () {

                const input = document.getElementById(
                    button.dataset.target
                );

                const icon = button.querySelector("i");

                const isHidden =
                    input.type === "password";

                input.type =
                    isHidden ? "text" : "password";

                icon.classList.toggle(
                    "fa-eye",
                    !isHidden
                );

                icon.classList.toggle(
                    "fa-eye-slash",
                    isHidden
                );

                button.setAttribute(
                    "aria-label",
                    isHidden
                        ? "Hide password"
                        : "Show password"
                );

                button.setAttribute(
                    "aria-pressed",
                    String(isHidden)
                );

            });

        });

        /* ==================================
           REAL-TIME PASSWORD MATCHING
        ================================== */

        const password =
            document.getElementById("password");

        const confirmPassword =
            document.getElementById("confirm_password");

        const passwordMatch =
            document.getElementById("passwordMatch");

        function checkPasswords() {

            if (confirmPassword.value === "") {

                passwordMatch.textContent = "";

                passwordMatch.className =
                    "password-match";

                confirmPassword.setCustomValidity("");

                return;

            }

            if (
                password.value === confirmPassword.value
            ) {

                passwordMatch.textContent =
                    "Passwords match.";

                passwordMatch.className =
                    "password-match matched";

                confirmPassword.setCustomValidity("");

            } else {

                passwordMatch.textContent =
                    "Passwords do not match.";

                passwordMatch.className =
                    "password-match unmatched";

                confirmPassword.setCustomValidity(
                    "Passwords do not match."
                );

            }

        }

        password.addEventListener(
            "input",
            checkPasswords
        );

        confirmPassword.addEventListener(
            "input",
            checkPasswords
        );

    </script>

</body>

</html>

<?php

$conn->close();

?>