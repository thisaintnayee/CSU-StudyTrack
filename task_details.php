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
   GET TASK ID
======================================== */

$task_id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$task_id || $task_id < 1) {
    header("Location: tasks.php");
    exit();
}

/* ========================================
   CSRF PROTECTION
======================================== */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

/* ========================================
   HELPER FUNCTIONS
======================================== */

function e($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function statusClass($status) {

    return strtolower(
        str_replace(" ", "-", $status)
    );
}

function formatTaskDate($value, $format) {

    if (
        empty($value) ||
        substr($value, 0, 10) === "0000-00-00"
    ) {
        return "Not set";
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date($format, $timestamp)
        : "Not set";
}

/* ========================================
   RETRIEVE SELECTED TASK
======================================== */

$stmt = $conn->prepare(
    "SELECT
        tasks.task_id,
        tasks.user_id,
        tasks.subject_id,
        tasks.task_title,
        tasks.description,
        tasks.study_schedule,
        tasks.deadline,
        tasks.status,
        tasks.priority,
        subjects.subject_name

     FROM tasks

     LEFT JOIN subjects
        ON tasks.subject_id = subjects.subject_id
        AND tasks.user_id = subjects.user_id

     WHERE tasks.task_id = ?
     AND tasks.user_id = ?

     LIMIT 1"
);

$stmt->bind_param(
    "ii",
    $task_id,
    $user_id
);

$stmt->execute();

$task = $stmt
    ->get_result()
    ->fetch_assoc();

$stmt->close();

/* ========================================
   TASK NOT FOUND
======================================== */

if (!$task) {

    $_SESSION["task_error"] =
        "The requested task could not be found.";

    header("Location: tasks.php");
    exit();
}

/* ========================================
   PROCESS TASK ACTIONS
======================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $csrf_token,
        $_POST["csrf_token"] ?? ""
    )) {

        http_response_code(403);
        exit("Invalid request.");
    }

    $action = $_POST["action"] ?? "";

    try {

        /* ========================================
           MARK TASK AS COMPLETE
        ======================================== */

        if ($action === "complete") {

            $new_status = "Completed";

            $stmt = $conn->prepare(
                "UPDATE tasks
                 SET status = ?
                 WHERE task_id = ?
                 AND user_id = ?"
            );

            $stmt->bind_param(
                "sii",
                $new_status,
                $task_id,
                $user_id
            );

            $stmt->execute();

            $stmt->close();

            $_SESSION["task_detail_success"] =
                "Great work! Your task has been completed.";

            header(
                "Location: task_details.php?id=" .
                $task_id
            );

            exit();
        }

        /* ========================================
           UNDO TASK COMPLETION
        ======================================== */

        elseif ($action === "undo") {

            $new_status = "Incomplete";

            $stmt = $conn->prepare(
                "UPDATE tasks
                 SET status = ?
                 WHERE task_id = ?
                 AND user_id = ?
                 AND status = 'Completed'"
            );

            $stmt->bind_param(
                "sii",
                $new_status,
                $task_id,
                $user_id
            );

            $stmt->execute();

            $stmt->close();

            $_SESSION["task_detail_success"] =
                "Task marked as incomplete.";

            header(
                "Location: task_details.php?id=" .
                $task_id
            );

            exit();
        }

        /* ========================================
           DELETE TASK
        ======================================== */

        elseif ($action === "delete") {

            $stmt = $conn->prepare(
                "DELETE FROM tasks
                 WHERE task_id = ?
                 AND user_id = ?"
            );

            $stmt->bind_param(
                "ii",
                $task_id,
                $user_id
            );

            $stmt->execute();

            $stmt->close();

            $_SESSION["task_success"] =
                "Study task deleted successfully.";

            header("Location: tasks.php");
            exit();
        }

        else {

            $error = "Invalid task action.";
        }

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error =
            "Unable to update the task. Please try again.";
    }
}

/* ========================================
   SUCCESS MESSAGE
======================================== */

$success =
    $_SESSION["task_detail_success"] ?? "";

unset($_SESSION["task_detail_success"]);

/* ========================================
   CALCULATE OVERALL STUDY PROGRESS
======================================== */

$stmt = $conn->prepare(
    "SELECT

        COUNT(*) AS total_tasks,

        COALESCE(
            SUM(
                CASE
                    WHEN status = 'Completed'
                    THEN 1
                    ELSE 0
                END
            ),
            0
        ) AS completed_tasks

     FROM tasks

     WHERE user_id = ?"
);

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$progress_data = $stmt
    ->get_result()
    ->fetch_assoc();

$stmt->close();

$total_tasks = (int) (
    $progress_data["total_tasks"] ?? 0
);

$completed_tasks = (int) (
    $progress_data["completed_tasks"] ?? 0
);

/* CURRENT OVERALL PROGRESS */

$current_progress = $total_tasks > 0

    ? (int) round(
        ($completed_tasks / $total_tasks) * 100
    )

    : 0;

/* CHECK IF SELECTED TASK IS COMPLETED */

$is_completed =
    $task["status"] === "Completed";

/* PROJECTED OVERALL PROGRESS */

$projected_completed = $completed_tasks;

if (!$is_completed) {

    $projected_completed++;
}

$projected_progress = $total_tasks > 0

    ? min(
        100,
        (int) round(
            ($projected_completed / $total_tasks) * 100
        )
    )

    : 0;

/* ========================================
   TASK DISPLAY INFORMATION
======================================== */

$status_class = statusClass(
    $task["status"]
);

$priority_class = strtolower(
    $task["priority"] ?? "Medium"
);

$subject_name =
    $task["subject_name"] ?? "No subject";

$scheduled_display = formatTaskDate(
    $task["study_schedule"],
    "F j, Y"
);

$scheduled_time_display = formatTaskDate(
    $task["study_schedule"],
    "g:i A"
);

$deadline_display = formatTaskDate(
    $task["deadline"],
    "F j, Y"
);

$deadline_date = !empty($task["deadline"])
    ? substr($task["deadline"], 0, 10)
    : "";

$is_overdue =
    !$is_completed &&
    $deadline_display !== "Not set" &&
    $deadline_date < date("Y-m-d");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Task Details | CSU StudyTrack</title>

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

                    TASK OVERVIEW

                </div>

                <h2>Details</h2>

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

                        <h3>

                            <?= e($full_name) ?>

                        </h3>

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

            <div class="details-wrapper">

                <!-- =====================================
                     BACK TO TASKS
                ====================================== -->

                <a href="tasks.php"
                   class="back-link">

                    <i class="fa-solid fa-arrow-left"></i>

                    <span>Back to tasks</span>

                </a>

                <!-- =====================================
                     SUCCESS MESSAGE
                ====================================== -->

                <?php if ($success !== ""): ?>

                    <div class="alert success"
                         role="status">

                        <i class="fa-solid fa-circle-check"></i>

                        <?= e($success) ?>

                    </div>

                <?php endif; ?>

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
                     TASK DETAILS CARD
                ====================================== -->

                <section class="card details-card">

                    <!-- =====================================
                         DETAILS HEADER
                    ====================================== -->

                    <div class="details-header">

                        <div>

                            <div class="eyebrow green">

                                TASK DETAILS

                            </div>

                            <!-- TASK TITLE -->

                            <h1>

                                <?= e($task["task_title"]) ?>

                            </h1>

                            <!-- SUBJECT NAME -->

                            <p>

                                <i class="fa-solid fa-book-open"></i>

                                <?= e($subject_name) ?>

                            </p>

                        </div>

                        <!-- STATUS BADGE -->

                        <span class="status <?= e($status_class) ?>">

                            <?= e($task["status"]) ?>

                        </span>

                    </div>

                    <!-- =====================================
                         DETAILS BODY
                    ====================================== -->

                    <div class="details-body">

                        <!-- =====================================
                             LEFT COLUMN
                             TASK DESCRIPTION
                        ====================================== -->

                        <div class="details-description">

                            <h3>Description</h3>

                            <div class="description-text">

                                <?php if (
                                    !empty(trim($task["description"] ?? ""))
                                ): ?>

                                    <?= nl2br(
                                        e($task["description"])
                                    ) ?>

                                <?php else: ?>

                                    No description has been
                                    provided for this task.

                                <?php endif; ?>

                            </div>

                            <!-- =====================================
                                 COMPLETION MESSAGE
                            ====================================== -->

                            <?php if ($is_completed): ?>

                                <div class="completion-note completed">

                                    <h3>

                                        <i class="fa-solid fa-circle-check"></i>

                                        Task completed!

                                    </h3>

                                    <p>

                                        Great work! You have successfully
                                        completed this study task.

                                        Your overall study progress
                                        is now

                                        <strong style="display: inline;">

                                            <?= $current_progress ?>%.

                                        </strong>

                                    </p>

                                </div>

                            <?php else: ?>

                                <div class="completion-note">

                                    <h3>

                                        <i class="fa-solid fa-lightbulb"></i>

                                        Ready to wrap this up?

                                    </h3>

                                    <p>

                                        Completing this task will
                                        update your overall study
                                        progress to

                                        <strong style="display: inline;">

                                            <?= $projected_progress ?>%.

                                        </strong>

                                        Keep moving forward,
                                        one task at a time.

                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- =====================================
                             RIGHT COLUMN
                             TASK INFORMATION
                        ====================================== -->

                        <div class="details-meta">

                            <!-- =====================================
                                 STUDY SCHEDULE
                            ====================================== -->

                            <div class="meta-box">

                                <i class="fa-regular fa-clock"></i>

                                <div>

                                    <span>Schedule</span>

                                    <strong>

                                        <?= e($scheduled_display) ?>

                                    </strong>

                                    <?php if (
                                        $scheduled_display !== "Not set"
                                    ): ?>

                                        <p>

                                            <?= e($scheduled_time_display) ?>

                                        </p>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <!-- =====================================
                                 DEADLINE
                            ====================================== -->

                            <div class="meta-box">

                                <i class="fa-regular fa-calendar"></i>

                                <div>

                                    <span>Deadline</span>

                                    <strong>

                                        <?= e($deadline_display) ?>

                                    </strong>

                                    <?php if ($is_overdue): ?>

                                        <p class="priority-high">

                                            <i class="fa-solid fa-circle-exclamation"></i>

                                            Overdue

                                        </p>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <!-- =====================================
                                 PRIORITY
                            ====================================== -->

                            <div class="meta-box">

                                <i class="fa-solid fa-flag"></i>

                                <div>

                                    <span>Priority</span>

                                    <strong class="priority-<?= e($priority_class) ?>">

                                        <?= e(
                                            $task["priority"] ?? "Medium"
                                        ) ?>

                                    </strong>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- =====================================
                         DETAILS FOOTER
                    ====================================== -->

                    <div class="details-footer">

                        <!-- =====================================
                             EDIT TASK BUTTON
                        ====================================== -->

                        <a href="edit_task.php?id=<?= $task_id ?>"
                           class="btn outline">

                            <i class="fa-solid fa-pen-to-square"></i>

                            <span>Edit task</span>

                        </a>

                        <!-- =====================================
                             DELETE TASK BUTTON
                        ====================================== -->

                        <form method="POST"
                              onsubmit="return confirmDelete();">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrf_token) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="delete">

                            <button type="submit"
                                    class="btn danger">

                                <i class="fa-solid fa-trash"></i>

                                <span>Delete</span>

                            </button>

                        </form>

                        <!-- =====================================
                             COMPLETE OR UNDO BUTTON
                        ====================================== -->

                        <?php if ($is_completed): ?>

                            <!-- UNDO COMPLETION -->

                            <form method="POST">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e($csrf_token) ?>">

                                <input type="hidden"
                                       name="action"
                                       value="undo">

                                <button type="submit"
                                        class="btn undo undo-button">

                                    <i class="fa-solid fa-rotate-left"></i>

                                    <span>Undo completion</span>

                                </button>

                            </form>

                        <?php else: ?>

                            <!-- MARK AS COMPLETE -->

                            <form method="POST">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e($csrf_token) ?>">

                                <input type="hidden"
                                       name="action"
                                       value="complete">

                                <button type="submit"
                                        class="btn green complete-button">

                                    <i class="fa-solid fa-check"></i>

                                    <span>Mark as complete</span>

                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- =====================================
         PROFILE JAVASCRIPT
    ====================================== -->

    <script src="profile.js"></script>

    <!-- =====================================
         DELETE CONFIRMATION
    ====================================== -->

    <script>

        function confirmDelete() {

            return confirm(
                "Are you sure you want to delete this study task? " +
                "This action cannot be undone."
            );

        }

    </script>

</body>

</html>

<?php

$conn->close();

?>