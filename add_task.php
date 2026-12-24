<?php

session_start();

require_once __DIR__ . "/config/database.php";

date_default_timezone_set("Asia/Manila");

/* ========================================
   AUTHENTICATION
======================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$full_name = $_SESSION["full_name"] ?? "Student";

$error = "";

/* ========================================
   CSRF PROTECTION
======================================== */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* ========================================
   CANCEL TASK CREATION
======================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["cancel"])
) {
    if (!hash_equals(
        $csrf_token,
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    unset($_SESSION["task_draft"]);

    header("Location: tasks.php");
    exit();
}

/* ========================================
   RESTORE SAVED TASK DRAFT
======================================== */

$draft = $_SESSION["task_draft"] ?? [];

if ((int) ($draft["user_id"] ?? 0) !== $user_id) {
    $draft = [];
}

$task_title = $draft["task_title"] ?? "";
$description = $draft["description"] ?? "";

$subject_id = (int) (
    $_GET["subject_id"] ??
    $draft["subject_id"] ??
    0
);

$new_subject = $draft["new_subject"] ?? "";

$status = $draft["status"] ?? "Incomplete";

$priority = $draft["priority"] ?? "Medium";

/* ========================================
   RETRIEVE EXISTING SUBJECTS
======================================== */

$stmt = $conn->prepare(
    "SELECT subject_id, subject_name
     FROM subjects
     WHERE user_id = ?
     ORDER BY subject_name ASC"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$subjects = $stmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();

/* ========================================
   PROCESS STEP 1
======================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $csrf_token,
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $task_title = trim(
        $_POST["task_title"] ?? ""
    );

    $description = trim(
        $_POST["description"] ?? ""
    );

    $subject_id = (int) (
        $_POST["subject_id"] ?? 0
    );

    $new_subject = trim(
        $_POST["new_subject"] ?? ""
    );

    $status = $_POST["status"] ?? "Incomplete";

    $priority = $_POST["priority"] ?? "Medium";

    /* ========================================
       VALIDATION
    ======================================== */

    $allowed_status = [
        "Incomplete",
        "In Progress",
        "Completed"
    ];

    $allowed_priority = [
        "Low",
        "Medium",
        "High"
    ];

    if ($task_title === "") {

        $error = "Please enter a task title.";

    } elseif (mb_strlen($task_title) > 150) {

        $error = "Task title must not exceed 150 characters.";

    } elseif ($subject_id === 0) {

        $error = "Please select a subject.";

    } elseif (
        $subject_id === -1 &&
        $new_subject === ""
    ) {

        $error = "Please enter the new subject name.";

    } elseif (
        $subject_id === -1 &&
        mb_strlen($new_subject) > 100
    ) {

        $error = "Subject name must not exceed 100 characters.";

    } elseif (!in_array(
        $status,
        $allowed_status,
        true
    )) {

        $error = "Invalid task status.";

    } elseif (!in_array(
        $priority,
        $allowed_priority,
        true
    )) {

        $error = "Invalid priority level.";

    } else {

        /* VERIFY SELECTED SUBJECT */

        if ($subject_id !== -1) {

            $valid_subject = false;

            foreach ($subjects as $subject) {

                if (
                    (int) $subject["subject_id"]
                    === $subject_id
                ) {

                    $valid_subject = true;

                    break;
                }
            }

            if (!$valid_subject) {

                $error = "The selected subject is invalid.";
            }
        }
    }

    /* ========================================
       SAVE TEMPORARY TASK INFORMATION
    ======================================== */

    if ($error === "") {

        $_SESSION["task_draft"] = [

            "user_id" => $user_id,

            "task_title" => $task_title,

            "description" => $description,

            "subject_id" => $subject_id,

            "new_subject" => $subject_id === -1
                ? $new_subject
                : "",

            "status" => $status,

            "priority" => $priority

        ];

        header("Location: schedule.php");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Study Task | CSU StudyTrack</title>

    <!-- TASK STYLESHEET -->

    <link rel="stylesheet"
          href="tasks.css?v=<?= filemtime(__DIR__ . '/tasks.css') ?>">

    <!-- FONT AWESOME -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- WEBSITE LOGO -->

    <link rel="icon" href="logo.png.png">
    
    <script defer src="studytrack-mobile.js?v=2"></script>

</head>

<body class="tasks-page">

    <!-- =====================================
         SHARED SIDEBAR
    ====================================== -->

    <?php require __DIR__ . "/sidebar.php"; ?>

    <!-- =====================================
         WORKSPACE
    ====================================== -->

    <div class="workspace">

        <!-- =====================================
             TOPBAR
        ====================================== -->

        <header class="topbar">

            <div>

                <div class="eyebrow">

                    PLAN YOUR WORK

                </div>

                <h2>New task</h2>

            </div>

            <!-- =====================================
                 PROFILE CONTAINER
            ====================================== -->

            <div class="profile-container">

                <button class="profile-button"
                        type="button"
                        onclick="toggleProfile()"
                        aria-expanded="false"
                        aria-controls="profileDropdown">

                    <span class="profile-avatar">

                        <?= e(
                            strtoupper(
                                substr($full_name, 0, 1)
                            )
                        ) ?>

                    </span>

                    <span>

                        <?= e($full_name) ?>

                    </span>

                    <i class="fa-solid fa-chevron-down"></i>

                </button>

                <!-- PROFILE DROPDOWN -->

                <div class="profile-dropdown"
                     id="profileDropdown">

                    <div class="profile-info">

                        <div class="profile-avatar large">

                            <?= e(
                                strtoupper(
                                    substr($full_name, 0, 1)
                                )
                            ) ?>

                        </div>

                        <h3><?= e($full_name) ?></h3>

                        <p>Student account</p>

                    </div>

                    <hr>

                    <a href="profile.php">

                        <i class="fa-regular fa-user"></i>

                        <span>My profile</span>

                    </a>

                    <a href="edit_profile.php">

                        <i class="fa-solid fa-user-pen"></i>

                        <span>Edit profile</span>

                    </a>

                    <a href="change_password.php">

                        <i class="fa-solid fa-lock"></i>

                        <span>Change password</span>

                    </a>

                    <hr>

                    <a href="logout.php"
                       class="logout-link">

                        <i class="fa-solid fa-right-from-bracket"></i>

                        <span>Log out</span>

                    </a>

                </div>

            </div>

        </header>

        <!-- =====================================
             MAIN CONTENT
        ====================================== -->

        <main class="content">

            <div class="form-wrapper">

                <!-- =====================================
                     FORM HEADING
                ====================================== -->

                <div class="form-heading">

                    <div class="eyebrow green">

                        STEP 1 OF 2

                    </div>

                    <h1>Add a study task</h1>

                    <p>

                        Capture the essentials first.
                        You'll set the schedule and deadline
                        on the next step.

                    </p>

                </div>

                <!-- =====================================
                     STEP INDICATOR
                ====================================== -->

                <div class="step-indicator"
                     role="progressbar"
                     aria-label="Task creation progress"
                     aria-valuemin="0"
                     aria-valuemax="2"
                     aria-valuenow="1">

                    <span class="active"></span>

                    <span></span>

                </div>

                <!-- =====================================
                     ERROR MESSAGE
                ====================================== -->

                <?php if ($error !== ""): ?>

                    <div class="alert error"
                         role="alert">

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <?= e($error) ?>

                    </div>

                <?php endif; ?>

                <!-- =====================================
                     TASK FORM CARD
                ====================================== -->

                <section class="card form-card">

                    <form method="POST"
                          class="task-form">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrf_token) ?>">

                        <!-- =====================================
                             TASK TITLE
                        ====================================== -->

                        <div class="form-group">

                            <label for="task_title">

                                Task title

                            </label>

                            <input type="text"
                                   id="task_title"
                                   name="task_title"
                                   placeholder="e.g. Calculus assignment"
                                   maxlength="150"
                                   value="<?= e($task_title) ?>"
                                   required>

                        </div>

                        <!-- =====================================
                             DESCRIPTION
                        ====================================== -->

                        <div class="form-group">

                            <label for="description">

                                Description

                            </label>

                            <textarea id="description"
                                      name="description"
                                      rows="4"
                                      placeholder="What do you need to accomplish?"><?= e($description) ?></textarea>

                        </div>

                        <!-- =====================================
                             SUBJECT AND STATUS
                        ====================================== -->

                        <div class="form-row">

                            <!-- SUBJECT -->

                            <div class="form-group">

                                <label for="subject_id">

                                    Subject

                                </label>

                                <select id="subject_id"
                                        name="subject_id"
                                        required>

                                    <option value="">

                                        Select a subject

                                    </option>

                                    <?php foreach ($subjects as $subject): ?>

                                        <option
                                            value="<?= (int) $subject["subject_id"] ?>"

                                            <?= $subject_id === (int) $subject["subject_id"]
                                                ? "selected"
                                                : "" ?>>

                                            <?= e($subject["subject_name"]) ?>

                                        </option>

                                    <?php endforeach; ?>

                                    <option value="-1"
                                            <?= $subject_id === -1
                                                ? "selected"
                                                : "" ?>>

                                        + Add new subject

                                    </option>

                                </select>

                            </div>

                            <!-- STATUS -->

                            <div class="form-group">

                                <label for="status">

                                    Status

                                </label>

                                <select id="status"
                                        name="status"
                                        required>

                                    <option value="Incomplete"
                                            <?= $status === "Incomplete"
                                                ? "selected"
                                                : "" ?>>

                                        Incomplete

                                    </option>

                                    <option value="In Progress"
                                            <?= $status === "In Progress"
                                                ? "selected"
                                                : "" ?>>

                                        In Progress

                                    </option>

                                    <option value="Completed"
                                            <?= $status === "Completed"
                                                ? "selected"
                                                : "" ?>>

                                        Completed

                                    </option>

                                </select>

                            </div>

                        </div>

                        <!-- =====================================
                             NEW SUBJECT INPUT
                        ====================================== -->

                        <div class="form-group"
                             id="newSubjectGroup"
                             style="display: <?= $subject_id === -1
                                 ? 'flex'
                                 : 'none' ?>;">

                            <label for="new_subject">

                                New subject name

                            </label>

                            <input type="text"
                                   id="new_subject"
                                   name="new_subject"
                                   maxlength="100"
                                   placeholder="e.g. Differential Calculus"
                                   value="<?= e($new_subject) ?>">

                            <small>

                                This subject will automatically
                                appear on your Subjects page
                                after saving the task.

                            </small>

                        </div>

                        <!-- =====================================
                             PRIORITY
                        ====================================== -->

                        <div class="form-group">

                            <label for="priority">

                                Priority

                            </label>

                            <select id="priority"
                                    name="priority"
                                    required>

                                <option value="Low"
                                        <?= $priority === "Low"
                                            ? "selected"
                                            : "" ?>>

                                    Low

                                </option>

                                <option value="Medium"
                                        <?= $priority === "Medium"
                                            ? "selected"
                                            : "" ?>>

                                    Medium

                                </option>

                                <option value="High"
                                        <?= $priority === "High"
                                            ? "selected"
                                            : "" ?>>

                                    High

                                </option>

                            </select>

                        </div>

                        <!-- =====================================
                             FORM ACTIONS
                        ====================================== -->

                        <div class="form-actions">

                            <!-- CANCEL BUTTON -->

                            <button type="submit"
                                    name="cancel"
                                    value="1"
                                    class="btn outline"
                                    formnovalidate>

                                Cancel

                            </button>

                            <!-- CONTINUE BUTTON -->

                            <button type="submit"
                                    class="btn orange save-task-button">

                                <span>Continue</span>

                                <i class="fa-solid fa-arrow-right"></i>

                            </button>

                        </div>

                    </form>

                </section>

            </div>

        </main>

    </div>

    <!-- =====================================
         PROFILE JAVASCRIPT
    ====================================== -->

    <script src="profile.js"></script>

    <!-- =====================================
         NEW SUBJECT JAVASCRIPT
    ====================================== -->

    <script>

        const subjectSelect =
            document.getElementById("subject_id");

        const newSubjectGroup =
            document.getElementById("newSubjectGroup");

        const newSubjectInput =
            document.getElementById("new_subject");

        function toggleNewSubject() {

            const isNewSubject =
                subjectSelect.value === "-1";

            newSubjectGroup.style.display =
                isNewSubject ? "flex" : "none";

            newSubjectInput.required =
                isNewSubject;

            newSubjectInput.disabled =
                !isNewSubject;

        }

        subjectSelect.addEventListener(
            "change",
            toggleNewSubject
        );

        toggleNewSubject();

    </script>

</body>

</html>

<?php

$conn->close();

?>