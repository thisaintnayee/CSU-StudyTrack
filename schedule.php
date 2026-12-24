<?php

session_start();

require_once __DIR__ . "/config/database.php";

date_default_timezone_set("Asia/Manila");

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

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
   RETRIEVE TASK DRAFT FROM STEP 1
======================================== */

$draft = $_SESSION["task_draft"] ?? [];

if (
    empty($draft) ||
    (int) ($draft["user_id"] ?? 0) !== $user_id
) {
    header("Location: add_task.php");
    exit();
}

$task_title = $draft["task_title"];
$description = $draft["description"];
$subject_id = (int) $draft["subject_id"];
$new_subject = $draft["new_subject"] ?? "";
$status = $draft["status"];
$priority = $draft["priority"];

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
   DATE VALIDATION
======================================== */

function validDate($value) {

    $date = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $value
    );

    return $date !== false &&
           $date->format("Y-m-d") === $value;
}

/* ========================================
   RETRIEVE SUBJECT NAME
======================================== */

$subject_name = "";

if ($subject_id === -1) {

    $subject_name = $new_subject;

} else {

    $stmt = $conn->prepare(
        "SELECT subject_name
         FROM subjects
         WHERE subject_id = ?
         AND user_id = ?
         LIMIT 1"
    );

    $stmt->bind_param(
        "ii",
        $subject_id,
        $user_id
    );

    $stmt->execute();

    $subject = $stmt
        ->get_result()
        ->fetch_assoc();

    $stmt->close();

    if (!$subject) {

        header("Location: add_task.php");
        exit();
    }

    $subject_name = $subject["subject_name"];
}

/* ========================================
   DEFAULT SCHEDULE VALUES
======================================== */

$scheduled_date =
    $draft["scheduled_date"] ?? date("Y-m-d");

$scheduled_time =
    $draft["scheduled_time"] ?? "19:00";

$deadline =
    $draft["deadline"] ?? date("Y-m-d");

/* ========================================
   PROCESS STEP 2
======================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $csrf_token,
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $scheduled_date = trim(
        $_POST["scheduled_date"] ?? ""
    );

    $scheduled_time = trim(
        $_POST["scheduled_time"] ?? ""
    );

    $deadline = trim(
        $_POST["deadline"] ?? ""
    );

    /* ========================================
       PRESERVE SCHEDULE INFORMATION
    ======================================== */

    $_SESSION["task_draft"]["scheduled_date"] =
        $scheduled_date;

    $_SESSION["task_draft"]["scheduled_time"] =
        $scheduled_time;

    $_SESSION["task_draft"]["deadline"] =
        $deadline;

    /* ========================================
       BACK BUTTON
    ======================================== */

    if (isset($_POST["back"])) {

        header("Location: add_task.php");
        exit();
    }

    /* ========================================
       VALIDATE SCHEDULE AND DEADLINE
    ======================================== */

    if (!validDate($scheduled_date)) {

        $error = "Please select a valid study date.";

    } elseif (!preg_match(
        '/^([01][0-9]|2[0-3]):[0-5][0-9]$/',
        $scheduled_time
    )) {

        $error = "Please select a valid study time.";

    } elseif (!validDate($deadline)) {

        $error = "Please select a valid deadline.";

    } elseif ($deadline < $scheduled_date) {

        $error =
            "The deadline must be on or after your scheduled study date.";

    } elseif (
        trim($task_title) === "" ||
        mb_strlen($task_title) > 150
    ) {

        $error = "Invalid task title.";

    } elseif (!in_array(
        $status,
        ["Incomplete", "In Progress", "Completed"],
        true
    )) {

        $error = "Invalid task status.";

    } elseif (!in_array(
        $priority,
        ["Low", "Medium", "High"],
        true
    )) {

        $error = "Invalid task priority.";

    } elseif (
        $subject_id === -1 &&
        (
            trim($new_subject) === "" ||
            mb_strlen($new_subject) > 100
        )
    ) {

        $error = "Invalid subject name.";
    }

    /* ========================================
       SAVE TASK TO DATABASE
    ======================================== */

    if ($error === "") {

        $study_schedule =
            $scheduled_date . " " .
            $scheduled_time . ":00";

        $transaction_started = false;

        try {

            $conn->begin_transaction();

            $transaction_started = true;

            /* ========================================
               LOCK USER RECORD
               Prevent duplicate subject creation
               during simultaneous requests
            ======================================== */

            $stmt = $conn->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $user_id);

            $stmt->execute();

            $locked_user = $stmt
                ->get_result()
                ->fetch_assoc();

            $stmt->close();

            if (!$locked_user) {

                throw new RuntimeException(
                    "User account not found."
                );
            }

            /* ========================================
               CREATE OR REUSE SUBJECT
            ======================================== */

            if ($subject_id === -1) {

                $stmt = $conn->prepare(
                    "SELECT subject_id
                     FROM subjects
                     WHERE user_id = ?
                     AND LOWER(subject_name) = LOWER(?)
                     LIMIT 1"
                );

                $stmt->bind_param(
                    "is",
                    $user_id,
                    $new_subject
                );

                $stmt->execute();

                $existing_subject = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if ($existing_subject) {

                    $saved_subject_id = (int)
                        $existing_subject["subject_id"];

                } else {

                    /* INSERT NEW SUBJECT */

                    $stmt = $conn->prepare(
                        "INSERT INTO subjects (
                            user_id,
                            subject_name
                        )
                        VALUES (?, ?)"
                    );

                    $stmt->bind_param(
                        "is",
                        $user_id,
                        $new_subject
                    );

                    $stmt->execute();

                    $saved_subject_id =
                        (int) $conn->insert_id;

                    $stmt->close();
                }

            } else {

                /* ========================================
                   VERIFY EXISTING SUBJECT OWNERSHIP
                ======================================== */

                $stmt = $conn->prepare(
                    "SELECT subject_id
                     FROM subjects
                     WHERE subject_id = ?
                     AND user_id = ?
                     LIMIT 1
                     FOR UPDATE"
                );

                $stmt->bind_param(
                    "ii",
                    $subject_id,
                    $user_id
                );

                $stmt->execute();

                $existing_subject = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if (!$existing_subject) {

                    throw new RuntimeException(
                        "The selected subject no longer exists."
                    );
                }

                $saved_subject_id = $subject_id;
            }

            /* ========================================
               INSERT STUDY TASK
            ======================================== */

            $stmt = $conn->prepare(
                "INSERT INTO tasks (
                    user_id,
                    subject_id,
                    task_title,
                    description,
                    study_schedule,
                    deadline,
                    status,
                    priority
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iissssss",
                $user_id,
                $saved_subject_id,
                $task_title,
                $description,
                $study_schedule,
                $deadline,
                $status,
                $priority
            );

            $stmt->execute();

            $stmt->close();

            /* ========================================
               COMMIT DATABASE TRANSACTION
            ======================================== */

            $conn->commit();

            $transaction_started = false;

            /* CLEAR TEMPORARY TASK DRAFT */

            unset($_SESSION["task_draft"]);

            /* SUCCESS MESSAGE */

            $_SESSION["task_success"] =
                "Study task added successfully!";

            /* RETURN TO TASKS PAGE */

            header("Location: tasks.php");
            exit();

        } catch (Throwable $exception) {

            if ($transaction_started) {
                $conn->rollback();
            }

            error_log($exception->getMessage());

            $error =
                "Unable to save your study task. Please try again.";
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

    <title>Schedule | CSU StudyTrack</title>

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

                    PLAN YOUR TIME

                </div>

                <h2>Schedule</h2>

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

                        STEP 2 OF 2

                    </div>

                    <h1>Set schedule &amp; deadline</h1>

                    <p>

                        Choose a focused study window
                        and give yourself a clear finish line.

                    </p>

                </div>

                <!-- =====================================
                     STEP INDICATORS
                ====================================== -->

                <div class="step-indicator"
                     role="progressbar"
                     aria-label="Task creation progress"
                     aria-valuemin="0"
                     aria-valuemax="2"
                     aria-valuenow="2">

                    <span class="active"></span>

                    <span class="active"></span>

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
                     SCHEDULE FORM CARD
                ====================================== -->

                <section class="card form-card">

                    <!-- =====================================
                         GOLD TASK SUMMARY
                    ====================================== -->

                    <div class="schedule-preview">

                        <i class="fa-solid fa-calendar-check"></i>

                        <div>

                            <p>Scheduling task</p>

                            <h3>

                                <?= e($task_title) ?>

                            </h3>

                            <p>

                                <?= e($subject_name) ?>

                            </p>

                        </div>

                    </div>

                    <!-- =====================================
                         SCHEDULE FORM
                    ====================================== -->

                    <form method="POST"
                          class="task-form"
                          id="scheduleForm">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrf_token) ?>">

                        <!-- =====================================
                             SCHEDULED DATE AND TIME
                        ====================================== -->

                        <div class="form-row">

                            <!-- SCHEDULED DATE -->

                            <div class="form-group">

                                <label for="scheduled_date">

                                    Scheduled date

                                </label>

                                <input type="date"
                                       id="scheduled_date"
                                       name="scheduled_date"
                                       value="<?= e($scheduled_date) ?>"
                                       required>

                            </div>

                            <!-- SCHEDULED TIME -->

                            <div class="form-group">

                                <label for="scheduled_time">

                                    Scheduled time

                                </label>

                                <input type="time"
                                       id="scheduled_time"
                                       name="scheduled_time"
                                       value="<?= e($scheduled_time) ?>"
                                       required>

                            </div>

                        </div>

                        <!-- =====================================
                             DEADLINE
                        ====================================== -->

                        <div class="form-group">

                            <label for="deadline">

                                Deadline

                            </label>

                            <input type="date"
                                   id="deadline"
                                   name="deadline"
                                   min="<?= e($scheduled_date) ?>"
                                   value="<?= e($deadline) ?>"
                                   aria-describedby="deadlineHelp"
                                   required>

                            <small class="form-help"
                                   id="deadlineHelp">

                                Choose a deadline on or after
                                your scheduled study date.

                            </small>

                        </div>

                        <!-- =====================================
                             FORM ACTIONS
                        ====================================== -->

                        <div class="form-actions">

                            <!-- BACK BUTTON -->

                            <button type="submit"
                                    name="back"
                                    value="1"
                                    class="btn outline"
                                    formnovalidate>

                                <i class="fa-solid fa-arrow-left"></i>

                                <span>Back</span>

                            </button>

                            <!-- SAVE TASK BUTTON -->

                            <button type="submit"
                                    id="saveTaskButton"
                                    class="btn orange save-task-button">

                                <i class="fa-solid fa-check"></i>

                                <span>Save task</span>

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
         SCHEDULE VALIDATION JAVASCRIPT
    ====================================== -->

    <script>

        const scheduledDate =
            document.getElementById("scheduled_date");

        const deadline =
            document.getElementById("deadline");

        const scheduleForm =
            document.getElementById("scheduleForm");

        const saveTaskButton =
            document.getElementById("saveTaskButton");

        /* UPDATE MINIMUM DEADLINE */

        function updateDeadline() {

            deadline.min = scheduledDate.value;

            if (
                scheduledDate.value &&
                deadline.value &&
                deadline.value < scheduledDate.value
            ) {

                deadline.value = scheduledDate.value;

            }
        }

        scheduledDate.addEventListener(
            "change",
            updateDeadline
        );

        updateDeadline();

        /* PREVENT INVALID OR DUPLICATE SUBMISSIONS */

        scheduleForm.addEventListener(
            "submit",
            function(event) {

                if (
                    event.submitter &&
                    event.submitter.name === "back"
                ) {
                    return;
                }

                if (
                    deadline.value < scheduledDate.value
                ) {

                    event.preventDefault();

                    alert(
                        "The deadline must be on or after your scheduled study date."
                    );

                    return;
                }

                saveTaskButton.disabled = true;

                saveTaskButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

            }
        );

    </script>

</body>

</html>

<?php

$conn->close();

?>