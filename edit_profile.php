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

$error = "";

/* ==========================================
   CSRF PROTECTION
========================================== */

if (empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));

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
   RETRIEVE USER INFORMATION
========================================== */

$stmt = $conn->prepare(
    "SELECT full_name, username, email
     FROM users
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$user) {

    header("Location: logout.php");
    exit();

}

/* CURRENT ACCOUNT INFORMATION */

$current_name = $user["full_name"];

$initial = strtoupper(
    mb_substr(trim($current_name), 0, 1, "UTF-8")
);

/* ==========================================
   UPDATE PROFILE
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $full_name = trim($_POST["full_name"] ?? "");

    $username = strtolower(
        trim($_POST["username"] ?? "")
    );

    $email = strtolower(
        trim($_POST["email"] ?? "")
    );

    /* RETAIN INPUT VALUES */

    $user["full_name"] = $full_name;
    $user["username"] = $username;
    $user["email"] = $email;

    /* ======================================
       VALIDATE INFORMATION
    ====================================== */

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["csrf_token"],
            $token
        )
    ) {

        $error = "Invalid request. Please try again.";

    } elseif (
        $full_name === "" ||
        $username === "" ||
        $email === ""
    ) {

        $error = "Please complete all fields.";

    } elseif (strlen($full_name) > 100) {

        $error =
            "Full name must not exceed 100 characters.";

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

        $error =
            "Please enter a valid email address.";

    } elseif (
        !str_ends_with($email, "@carsu.edu.ph")
    ) {

        $error =
            "Only CSU institutional emails (@carsu.edu.ph) are allowed.";

    } else {

        try {

            /* ==================================
               CHECK DUPLICATE INFORMATION
            ================================== */

            $stmt = $conn->prepare(
                "SELECT user_id, username, email
                 FROM users
                 WHERE (username = ? OR email = ?)
                 AND user_id != ?"
            );

            $stmt->bind_param(
                "ssi",
                $username,
                $email,
                $user_id
            );

            $stmt->execute();

            $result = $stmt->get_result();

            while ($existing = $result->fetch_assoc()) {

                if (
                    strcasecmp(
                        $existing["username"],
                        $username
                    ) === 0
                ) {

                    $error =
                        "Username is already in use.";

                    break;

                }

                if (
                    strcasecmp(
                        $existing["email"],
                        $email
                    ) === 0
                ) {

                    $error =
                        "Email address is already registered.";

                    break;

                }

            }

            $stmt->close();

            /* ==================================
               SAVE PROFILE CHANGES
            ================================== */

            if ($error === "") {

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET full_name = ?,
                         username = ?,
                         email = ?
                     WHERE user_id = ?"
                );

                $stmt->bind_param(
                    "sssi",
                    $full_name,
                    $username,
                    $email,
                    $user_id
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    /* UPDATE SESSION INFORMATION */

                    $_SESSION["full_name"] = $full_name;

                    $_SESSION["username"] = $username;

                    $_SESSION["email"] = $email;

                    /* SUCCESS MESSAGE */

                    $_SESSION["success"] =
                        "Profile updated successfully!";

                    /* REDIRECT TO PROFILE */

                    $conn->close();

                    header("Location: profile.php");
                    exit();

                } else {

                    $error =
                        "Unable to update your profile.";

                    $stmt->close();

                }

            }

        } catch (mysqli_sql_exception $exception) {

            if ($exception->getCode() === 1062) {

                $error =
                    "Username or email is already in use.";

            } else {

                error_log(
                    "StudyTrack profile update error: " .
                    $exception->getMessage()
                );

                $error =
                    "Unable to update your profile. Please try again.";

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

    <title>Edit Profile | CSU StudyTrack</title>

    <link
        rel="icon"
        type="image/png"
        href="logo.png.png"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="account.css?v=<?= filemtime(__DIR__ . '/account.css') ?>"
    >

    <script defer src="studytrack-mobile.js?v=2"></script>
    
</head>

<body class="account-page edit-profile-page">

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

                    ACCOUNT SETTINGS

                </div>

                <h2>Edit profile</h2>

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

                        <?= e($current_name) ?>

                    </span>

                    <i class="fa-solid fa-chevron-down"></i>

                </button>

                <div
                    class="profile-dropdown"
                    id="profileDropdown"
                >

                    <a href="profile.php">

                        <i class="fa-regular fa-user"></i>

                        My profile

                    </a>

                    <a
                        href="edit_profile.php"
                        class="active"
                        aria-current="page"
                    >

                        <i class="fa-solid fa-user-pen"></i>

                        Edit profile

                    </a>

                    <a href="change_password.php">

                        <i class="fa-solid fa-lock"></i>

                        Change password

                    </a>

                    <hr>

                    <a
                        href="logout.php"
                        class="logout-link"
                    >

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

            <a
                href="profile.php"
                class="account-back-link"
            >

                <i class="fa-solid fa-arrow-left"></i>

                Back to profile

            </a>

            <!-- PAGE HEADING -->

            <section class="heading account-heading centered">

                <div class="eyebrow green">

                    MAKE IT YOURS

                </div>

                <h1>Edit profile</h1>

                <p>

                    Keep your personal information up to date.

                </p>

            </section>

            <!-- =================================
                 EDIT PROFILE FORM
            ================================== -->

            <div class="account-form-container">

                <section class="card account-form-card">

                    <!-- FORM HEADER -->

                    <div class="account-form-heading">

                        <div class="form-heading-icon">

                            <i class="fa-solid fa-user-pen"></i>

                        </div>

                        <div>

                            <h2>Personal information</h2>

                            <p>

                                Manage your student account details.

                            </p>

                        </div>

                    </div>

                    <!-- ERROR MESSAGE -->

                    <?php if ($error !== ""): ?>

                        <div
                            class="account-alert error"
                            role="alert"
                        >

                            <i class="fa-solid fa-circle-exclamation"></i>

                            <span>

                                <?= e($error) ?>

                            </span>

                        </div>

                    <?php endif; ?>

                    <!-- ACCOUNT PREVIEW -->

                    <div class="edit-account-preview">

                        <div class="edit-account-avatar">

                            <?= e($initial) ?>

                        </div>

                        <div class="edit-account-identity">

                            <h3>

                                <?= e($current_name) ?>

                            </h3>

                            <p>CSU StudyTrack account</p>

                        </div>

                        <span class="edit-account-badge">

                            <i class="fa-solid fa-graduation-cap"></i>

                            Student

                        </span>

                    </div>

                    <!-- EDIT FORM -->

                    <form
                        method="POST"
                        action="edit_profile.php"
                        class="account-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION["csrf_token"]) ?>"
                        >

                        <!-- FULL NAME -->

                        <div class="form-group">

                            <label for="full_name">

                                Full name

                            </label>

                            <div class="account-input-wrapper">

                                <i class="fa-regular fa-user"></i>

                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    value="<?= e($user["full_name"]) ?>"
                                    placeholder="Enter your full name"
                                    maxlength="100"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                        </div>

                        <!-- USERNAME -->

                        <div class="form-group">

                            <label for="username">

                                Username

                            </label>

                            <div class="account-input-wrapper">

                                <i class="fa-solid fa-at"></i>

                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    value="<?= e($user["username"]) ?>"
                                    placeholder="Enter your username"
                                    minlength="3"
                                    maxlength="50"
                                    pattern="[a-zA-Z0-9_]{3,50}"
                                    autocomplete="username"
                                    required
                                >

                            </div>

                            <small class="helper-text">

                                Use letters, numbers, and underscores.

                            </small>

                        </div>

                        <!-- EMAIL ADDRESS -->

                        <div class="form-group">

                            <label for="email">

                                CSU institutional email

                            </label>

                            <div class="account-input-wrapper">

                                <i class="fa-regular fa-envelope"></i>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= e($user["email"]) ?>"
                                    placeholder="student@carsu.edu.ph"
                                    maxlength="150"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                            <small class="helper-text">

                                Only @carsu.edu.ph emails are accepted.

                            </small>

                        </div>

                        <!-- INFORMATION NOTICE -->

                        <div class="account-notice">

                            <div class="notice-icon">

                                <i class="fa-solid fa-circle-info"></i>

                            </div>

                            <div>

                                <h3>Keep your information updated</h3>

                                <p>

                                    Your updated username or email
                                    can be used the next time you
                                    log in to StudyTrack.

                                </p>

                            </div>

                        </div>

                        <!-- FORM ACTIONS -->

                        <div class="form-actions">

                            <a
                                href="profile.php"
                                class="account-button secondary"
                            >

                                Cancel

                            </a>

                            <button
                                type="submit"
                                class="account-button primary"
                            >

                                <i class="fa-solid fa-check"></i>

                                Save changes

                            </button>

                        </div>

                    </form>

                </section>

            </div>

        </main>

    </div>

    <!-- PROFILE DROPDOWN SCRIPT -->

    <script src="profile.js"></script>

</body>

</html>

<?php

$conn->close();

?>