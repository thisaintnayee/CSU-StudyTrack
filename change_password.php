<?php

session_start();

require_once __DIR__ . "/config/database.php";

date_default_timezone_set("Asia/Manila");

/* ==========================================
   CHECK USER LOGIN
========================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$full_name = $_SESSION["full_name"] ?? "Student";

$initial = strtoupper(substr(trim($full_name), 0, 1));

$error = "";

/* ==========================================
   CSRF PROTECTION
========================================== */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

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
   CHANGE PASSWORD PROCESS
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $current_password = $_POST["current_password"] ?? "";

    $new_password = $_POST["new_password"] ?? "";

    $confirm_password = $_POST["confirm_password"] ?? "";

    /* VALIDATE REQUEST */

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $error = "Invalid request. Please try again.";

    } elseif (
        !is_string($current_password) ||
        !is_string($new_password) ||
        !is_string($confirm_password)
    ) {

        $error = "Invalid password input.";

    } elseif (
        $current_password === "" ||
        $new_password === "" ||
        $confirm_password === ""
    ) {

        $error = "Please complete all fields.";

    } elseif (strlen($new_password) < 8) {

        $error = "New password must contain at least 8 characters.";

    } elseif (
        strlen($new_password) > 72 ||
        str_contains($new_password, "\0")
    ) {

        $error = "New password is too long or contains unsupported characters.";

    } elseif ($new_password !== $confirm_password) {

        $error = "New passwords do not match.";

    } elseif ($current_password === $new_password) {

        $error = "New password must be different from your current password.";

    } else {

        try {

            /* ==================================
               RETRIEVE CURRENT PASSWORD
            ================================== */

            $stmt = $conn->prepare(
                "SELECT password_hash
                 FROM users
                 WHERE user_id = ?"
            );

            $stmt->bind_param("i", $user_id);

            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            /* CHECK USER ACCOUNT */

            if (!$user) {

                header("Location: logout.php");
                exit();

            }

            /* ==================================
               VERIFY CURRENT PASSWORD
            ================================== */

            if (!password_verify(
                $current_password,
                $user["password_hash"]
            )) {

                $error = "Your current password is incorrect.";

            } elseif (password_verify(
                $new_password,
                $user["password_hash"]
            )) {

                $error = "Please choose a different password.";

            } else {

                /* SECURELY HASH NEW PASSWORD */

                $new_hash = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $old_hash = $user["password_hash"];

                /* ==================================
                   UPDATE PASSWORD IN DATABASE
                ================================== */

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET password_hash = ?
                     WHERE user_id = ?
                     AND password_hash = ?"
                );

                $stmt->bind_param(
                    "sis",
                    $new_hash,
                    $user_id,
                    $old_hash
                );

                if (
                    $stmt->execute() &&
                    $stmt->affected_rows === 1
                ) {

                    $stmt->close();

                    /* REGENERATE SESSION */

                    session_regenerate_id(true);

                    $_SESSION["csrf_token"] =
                        bin2hex(random_bytes(32));

                    /* SUCCESS MESSAGE */

                    $_SESSION["success"] =
                        "Password changed successfully!";

                    /* REDIRECT TO PROFILE */

                    $conn->close();

                    header("Location: profile.php");
                    exit();

                } else {

                    $error =
                        "Unable to change your password. Please try again.";

                    $stmt->close();

                }

            }

        } catch (Throwable $exception) {

            error_log(
                "StudyTrack password update error: " .
                $exception->getMessage()
            );

            $error =
                "Unable to change your password at the moment.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Change Password | CSU StudyTrack</title>

    <link rel="icon"
          type="image/png"
          href="logo.png.png">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet"
          href="account.css?v=<?= filemtime(__DIR__ . '/account.css') ?>">

</head>

<body class="account-page change-password-page">

    <!-- =====================================
         SHARED SIDEBAR
    ====================================== -->

    <?php require __DIR__ . "/sidebar.php"; ?>

    <!-- =====================================
         MAIN WORKSPACE
    ====================================== -->

    <div class="workspace">

        <!-- TOPBAR -->

        <header class="topbar">

            <div class="topbar-title">

                <div class="eyebrow">
                    ACCOUNT SECURITY
                </div>

                <h2>Change password</h2>

            </div>

            <!-- PROFILE DROPDOWN -->

            <div class="profile-menu">

                <button
                    type="button"
                    class="profile-button"
                    id="profileButton"
                    aria-expanded="false"
                    aria-controls="profileDropdown"
                >

                    <span class="avatar">

                        <?= e($initial) ?>

                    </span>

                    <span class="profile-name">

                        <?= e($full_name) ?>

                    </span>

                    <i class="fa-solid fa-chevron-down"></i>

                </button>

                <div class="profile-dropdown"
                     id="profileDropdown">

                    <a href="profile.php">

                        <i class="fa-regular fa-user"></i>

                        My profile

                    </a>

                    <a href="edit_profile.php">

                        <i class="fa-solid fa-user-pen"></i>

                        Edit profile

                    </a>

                    <a href="change_password.php"
                       class="active"
                       aria-current="page">

                        <i class="fa-solid fa-lock"></i>

                        Change password

                    </a>

                    <hr>

                    <a href="logout.php"
                       class="logout-link">

                        <i class="fa-solid fa-right-from-bracket"></i>

                        Log out

                    </a>

                </div>

            </div>

        </header>

        <!-- =================================
             MAIN CONTENT
        ================================== -->

        <main class="content">

            <!-- BACK TO PROFILE -->

            <a href="profile.php"
               class="account-back-link">

                <i class="fa-solid fa-arrow-left"></i>

                Back to profile

            </a>

            <!-- PAGE HEADING -->

            <section class="heading account-heading centered">

                <div class="eyebrow green">

                    STAY PROTECTED

                </div>

                <h1>Change password</h1>

                <p>

                    Keep your StudyTrack account safe and secure.

                </p>

            </section>

            <!-- =================================
                 CHANGE PASSWORD FORM
            ================================== -->

            <div class="account-form-container">

                <section class="card account-form-card">

                    <!-- FORM HEADER -->

                    <div class="account-form-heading">

                        <div class="form-heading-icon">

                            <i class="fa-solid fa-shield-halved"></i>

                        </div>

                        <div>

                            <h2>Account security</h2>

                            <p>

                                Choose a strong and unique password.

                            </p>

                        </div>

                    </div>

                    <!-- ERROR MESSAGE -->

                    <?php if ($error !== ""): ?>

                        <div class="account-alert error"
                             role="alert">

                            <i class="fa-solid fa-circle-exclamation"></i>

                            <span><?= e($error) ?></span>

                        </div>

                    <?php endif; ?>

                    <!-- ACCOUNT PREVIEW -->

                    <div class="edit-account-preview">

                        <div class="edit-account-avatar">

                            <?= e($initial) ?>

                        </div>

                        <div class="edit-account-identity">

                            <h3><?= e($full_name) ?></h3>

                            <p>CSU StudyTrack account</p>

                        </div>

                        <span class="edit-account-badge">

                            <i class="fa-solid fa-shield-halved"></i>

                            Security

                        </span>

                    </div>

                    <!-- PASSWORD FORM -->

                    <form
                        method="POST"
                        action="change_password.php"
                        class="account-form"
                        id="changePasswordForm"
                    >

                        <!-- CSRF TOKEN -->

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION["csrf_token"]) ?>"
                        >

                        <!-- CURRENT PASSWORD -->

                        <div class="form-group">

                            <label for="current_password">

                                Current password

                            </label>

                            <div class="account-input-wrapper password-field">

                                <i class="fa-solid fa-lock"></i>

                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    placeholder="Enter your current password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="current_password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >

                                    <i class="fa-regular fa-eye"></i>

                                </button>

                            </div>

                        </div>

                        <!-- NEW PASSWORD -->

                        <div class="form-group">

                            <label for="new_password">

                                New password

                            </label>

                            <div class="account-input-wrapper password-field">

                                <i class="fa-solid fa-key"></i>

                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    placeholder="Enter your new password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    maxlength="72"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="new_password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >

                                    <i class="fa-regular fa-eye"></i>

                                </button>

                            </div>

                            <!-- PASSWORD STRENGTH -->

                            <div class="password-strength"
                                 id="passwordStrength"
                                 hidden>

                                <div class="strength-header">

                                    <span>Password strength</span>

                                    <strong id="strengthText"></strong>

                                </div>

                                <div class="strength-track">

                                    <div class="strength-fill"
                                         id="strengthFill"></div>

                                </div>

                            </div>

                            <small class="helper-text">

                                Use at least 8 characters.

                            </small>

                        </div>

                        <!-- CONFIRM NEW PASSWORD -->

                        <div class="form-group">

                            <label for="confirm_password">

                                Confirm new password

                            </label>

                            <div class="account-input-wrapper password-field">

                                <i class="fa-solid fa-shield-halved"></i>

                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    placeholder="Confirm your new password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    maxlength="72"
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

                        <!-- =================================
                             PASSWORD REQUIREMENTS
                        ================================== -->

                        <div class="account-notice password-notice">

                            <div class="notice-icon">

                                <i class="fa-solid fa-shield-halved"></i>

                            </div>

                            <div class="password-requirements">

                                <h3>Password requirements</h3>

                                <p>

                                    Create a unique password that
                                    is difficult to guess.

                                </p>

                                <ul class="requirement-list">

                                    <li id="requirementLength">

                                        <i class="fa-regular fa-circle"></i>

                                        At least 8 characters

                                    </li>

                                    <li id="requirementDifferent">

                                        <i class="fa-regular fa-circle"></i>

                                        Different from current password

                                    </li>

                                    <li id="requirementMatch">

                                        <i class="fa-regular fa-circle"></i>

                                        Both new passwords match

                                    </li>

                                </ul>

                            </div>

                        </div>

                        <!-- FORM ACTIONS -->

                        <div class="form-actions">

                            <a href="profile.php"
                               class="account-button secondary">

                                Cancel

                            </a>

                            <button
                                type="submit"
                                class="account-button primary"
                            >

                                <i class="fa-solid fa-lock"></i>

                                Update password

                            </button>

                        </div>

                    </form>

                </section>

            </div>

        </main>

    </div>

    <!-- PROFILE DROPDOWN SCRIPT -->

    <script src="profile.js"></script>

    <!-- =====================================
         PASSWORD JAVASCRIPT
    ====================================== -->

    <script>

        /* ==================================
           SHOW AND HIDE PASSWORD
        ================================== */

        document.querySelectorAll(".password-toggle")
            .forEach(function (button) {

                button.addEventListener("click", function () {

                    const input = document.getElementById(
                        button.dataset.target
                    );

                    const icon = button.querySelector("i");

                    const isHidden = input.type === "password";

                    input.type = isHidden ? "text" : "password";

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
                        isHidden ? "Hide password" : "Show password"
                    );

                    button.setAttribute(
                        "aria-pressed",
                        String(isHidden)
                    );

                });

            });

        /* ==================================
           PASSWORD ELEMENTS
        ================================== */

        const currentPassword =
            document.getElementById("current_password");

        const newPassword =
            document.getElementById("new_password");

        const confirmPassword =
            document.getElementById("confirm_password");

        const passwordMatch =
            document.getElementById("passwordMatch");

        const passwordStrength =
            document.getElementById("passwordStrength");

        const strengthText =
            document.getElementById("strengthText");

        const strengthFill =
            document.getElementById("strengthFill");

        /* ==================================
           REQUIREMENT CHECKLIST
        ================================== */

        function updateRequirement(id, valid) {

            const item = document.getElementById(id);

            const icon = item.querySelector("i");

            item.classList.toggle("valid", valid);

            icon.className = valid
                ? "fa-solid fa-circle-check"
                : "fa-regular fa-circle";

        }

        /* ==================================
           PASSWORD STRENGTH ESTIMATE
        ================================== */

        function checkStrength() {

            const value = newPassword.value;

            if (value === "") {

                passwordStrength.hidden = true;

                return;

            }

            passwordStrength.hidden = false;

            let score = 0;

            if (value.length >= 8) score++;

            if (value.length >= 12) score++;

            if (/[a-z]/.test(value) &&
                /[A-Z]/.test(value)) score++;

            if (/[0-9]/.test(value)) score++;

            if (/[^a-zA-Z0-9]/.test(value)) score++;

            let level;
            let percentage;

            if (value.length < 8 || score <= 1) {

                level = "Weak";
                percentage = 25;

            } else if (score <= 3) {

                level = "Fair";
                percentage = 50;

            } else if (score === 4) {

                level = "Good";
                percentage = 75;

            } else {

                level = "Strong";
                percentage = 100;

            }

            strengthText.textContent = level;

            strengthFill.style.width = percentage + "%";

            passwordStrength.dataset.level =
                level.toLowerCase();

        }

        /* ==================================
           VALIDATE PASSWORDS
        ================================== */

        function validatePasswords() {

            const current = currentPassword.value;

            const next = newPassword.value;

            const confirm = confirmPassword.value;

            const validLength = next.length >= 8;

            const different =
                current !== "" &&
                next !== "" &&
                current !== next;

            const matching =
                next !== "" &&
                confirm !== "" &&
                next === confirm;

            updateRequirement(
                "requirementLength",
                validLength
            );

            updateRequirement(
                "requirementDifferent",
                different
            );

            updateRequirement(
                "requirementMatch",
                matching
            );

            /* VALIDATE NEW PASSWORD */

            if (next !== "" && next === current) {

                newPassword.setCustomValidity(
                    "New password must be different from your current password."
                );

            } else if (
                new TextEncoder().encode(next).length > 72
            ) {

                newPassword.setCustomValidity(
                    "Password must not exceed 72 bytes."
                );

            } else {

                newPassword.setCustomValidity("");

            }

            /* VALIDATE CONFIRMATION */

            if (confirm === "") {

                passwordMatch.textContent = "";

                passwordMatch.className = "password-match";

                confirmPassword.setCustomValidity("");

            } else if (matching) {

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

            checkStrength();

        }

        currentPassword.addEventListener(
            "input",
            validatePasswords
        );

        newPassword.addEventListener(
            "input",
            validatePasswords
        );

        confirmPassword.addEventListener(
            "input",
            validatePasswords
        );

    </script>

</body>

</html>

<?php $conn->close(); ?>