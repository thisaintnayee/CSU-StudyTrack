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
$success = "";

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

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

/* ========================================
   SUBJECT FILTER
======================================== */

$subject_filter = max(
    0,
    (int) ($_GET["subject_id"] ?? 0)
);

$return_url = "tasks.php";

if ($subject_filter > 0) {
    $return_url .= "?subject_id=" . $subject_filter;
}

/* ========================================
   COMPLETE, UNDO AND DELETE TASKS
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
    $task_id = (int) ($_POST["task_id"] ?? 0);

    try {

        if ($task_id <= 0) {
            throw new Exception("Invalid task.");
        }

        /* COMPLETE OR UNDO TASK */

        if ($action === "complete" || $action === "undo") {

            $new_status = $action === "complete"
                ? "Completed"
                : "Incomplete";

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

            $affected = $stmt->affected_rows;

            $stmt->close();

            $_SESSION["task_success"] = $affected > 0
                ? (
                    $action === "complete"
                    ? "Study task marked as completed!"
                    : "Task completion has been undone."
                )
                : "No task changes were made.";

            header("Location: " . $return_url);
            exit();
        }

        /* DELETE TASK */

        if ($action === "delete") {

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

            $affected = $stmt->affected_rows;

            $stmt->close();

            $_SESSION["task_success"] = $affected > 0
                ? "Study task deleted successfully."
                : "Task not found.";

            header("Location: " . $return_url);
            exit();
        }

        throw new Exception("Invalid task action.");

    } catch (Throwable $exception) {

        if ($exception instanceof mysqli_sql_exception) {

            error_log($exception->getMessage());

            $error = "Unable to update the task. Please try again.";

        } else {

            $error = $exception->getMessage();

        }
    }
}

/* ========================================
   SUCCESS MESSAGE
======================================== */

if (isset($_SESSION["task_success"])) {

    $success = $_SESSION["task_success"];

    unset($_SESSION["task_success"]);
}

/* ========================================
   RETRIEVE SAVED SUBJECTS
======================================== */

$stmt = $conn->prepare(
    "SELECT
        subject_id,
        subject_name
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
   SELECTED SUBJECT
======================================== */

$selected_subject = "";

foreach ($subjects as $subject) {

    if ((int) $subject["subject_id"] === $subject_filter) {

        $selected_subject = $subject["subject_name"];

        break;
    }
}

/* ========================================
   RETRIEVE SAVED TASKS
======================================== */

$sql = "SELECT
            tasks.*,
            subjects.subject_name

        FROM tasks

        INNER JOIN subjects
            ON tasks.subject_id = subjects.subject_id
            AND tasks.user_id = subjects.user_id

        WHERE tasks.user_id = ?";

if ($subject_filter > 0) {

    $sql .= " AND tasks.subject_id = ?";
}

/* Pending tasks first, completed tasks last */

$sql .= " ORDER BY
            CASE
                WHEN tasks.status = 'Completed'
                THEN 1
                ELSE 0
            END,
            tasks.deadline ASC,
            tasks.task_id ASC";

$stmt = $conn->prepare($sql);

if ($subject_filter > 0) {

    $stmt->bind_param(
        "ii",
        $user_id,
        $subject_filter
    );

} else {

    $stmt->bind_param("i", $user_id);
}

$stmt->execute();

$tasks = $stmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();

/* ========================================
   TASK STATISTICS
======================================== */

$total_tasks = count($tasks);

$completed_tasks = 0;
$pending_tasks = 0;

foreach ($tasks as $task) {

    if ($task["status"] === "Completed") {

        $completed_tasks++;

    } else {

        $pending_tasks++;
    }
}

/* ========================================
   ADD TASK URL
======================================== */

$add_task_url = "add_task.php";

if ($subject_filter > 0 && $selected_subject !== "") {

    $add_task_url .= "?subject_id=" . $subject_filter;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Tasks | CSU StudyTrack</title>

    <!-- TASKS CSS -->

    <link rel="stylesheet"
          href="tasks.css?v=<?= filemtime(__DIR__ . '/tasks.css') ?>">

    <!-- FONT AWESOME -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- WEBSITE LOGO -->

    <link rel="icon" href="logo.png.png">
	<?php include_once __DIR__ . '/header_photo.php'; ?>
    
    <script src="studytrack-mobile.js?v=6" defer></script>
    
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

                    STAY ORGANIZED

                </div>

                <h2>Tasks</h2>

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

            <!-- =====================================
                 PAGE HEADING
            ====================================== -->

            <div class="tasks-heading heading split">

                <div class="heading-text">

                    <div class="eyebrow green">

                        YOUR PLAN

                    </div>

                    <h1>

                        <?= $selected_subject !== ""
                            ? e($selected_subject)
                            : "Upcoming tasks" ?>

                    </h1>

                    <p>

                        Everything you need to focus on next,
                        ordered by deadline.

                    </p>

                </div>

                <!-- ADD TASK BUTTON -->

                <a href="<?= e($add_task_url) ?>"
                   class="add-task-button btn orange"
                   id="add">

                    <i class="fa-solid fa-plus"></i>

                    <span>Add task</span>

                </a>

            </div>

            <!-- =====================================
                 SUBJECT FILTER
            ====================================== -->

            <?php if ($subject_filter > 0): ?>

                <div class="task-filter-info">

                    <a href="subjects.php"
                       class="back-link">

                        <i class="fa-solid fa-arrow-left"></i>

                        Back to subjects

                    </a>

                    <a href="tasks.php"
                       class="accent">

                        View all tasks

                    </a>

                </div>

            <?php endif; ?>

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
                 TASK SUMMARY
            ====================================== -->

            <div class="task-summary">

                <span class="summary-item">

                    <i class="fa-solid fa-list-check"></i>

                    <?= $total_tasks ?>

                    <?= $total_tasks === 1
                        ? "task"
                        : "tasks" ?>

                </span>

                <span class="summary-item pending">

                    <i class="fa-regular fa-clock"></i>

                    <?= $pending_tasks ?> pending

                </span>

                <span class="summary-item completed">

                    <i class="fa-solid fa-circle-check"></i>

                    <?= $completed_tasks ?> completed

                </span>

            </div>

            <!-- =====================================
                 SAVED TASK CARDS
            ====================================== -->

            <div class="study-task-grid task-grid">

                <?php foreach ($tasks as $task): ?>

                    <?php

                    $task_id = (int) $task["task_id"];

                    $color = (int) $task["subject_id"] % 2 === 0
                        ? "blue"
                        : "orange";

                    $status_class = strtolower(
                        str_replace(
                            " ",
                            "-",
                            $task["status"]
                        )
                    );

                    $priority_class = strtolower(
                        $task["priority"]
                    );

                    $is_completed =
                        $task["status"] === "Completed";

                    $is_overdue =
                        !$is_completed &&
                        date(
                            "Y-m-d",
                            strtotime($task["deadline"])
                        ) < date("Y-m-d");

                    $details_url =
                        "task_details.php?id=" . $task_id;

                    if ($subject_filter > 0) {

                        $details_url .=
                            "&subject_id=" . $subject_filter;
                    }

                    ?>

                    <section class="card study-task-card task-card <?= e($color) ?>">

                        <!-- =====================================
                             TASK HEADER
                        ====================================== -->

                        <div class="task-card-top split">

                            <div class="task-icon icon-box">

                                <i class="fa-solid fa-list-check"></i>

                            </div>

                            <span class="task-badge status <?= e($status_class) ?>">

                                <?= e(
                                    strtoupper($task["status"])
                                ) ?>

                            </span>

                        </div>

                        <!-- =====================================
                             TASK INFORMATION
                        ====================================== -->

                        <div class="task-description">

                            <h2>

                                <?= e($task["task_title"]) ?>

                            </h2>

                            <p>

                                <i class="fa-solid fa-book-open"></i>

                                <?= e($task["subject_name"]) ?>

                            </p>

                        </div>

                        <hr class="task-divider">

                        <!-- =====================================
                             TASK SCHEDULE AND DEADLINE
                        ====================================== -->

                        <div class="task-dates">

                            <!-- STUDY SCHEDULE -->

                            <div class="task-date-row">

                                <i class="fa-regular fa-clock"></i>

                                <div>

                                    <span class="date-label">

                                        Scheduled

                                    </span>

                                    <p>

                                        <?= !empty($task["study_schedule"])
                                            ? e(
                                                date(
                                                    "F j, Y, g:i A",
                                                    strtotime(
                                                        $task["study_schedule"]
                                                    )
                                                )
                                            )
                                            : "No study schedule" ?>

                                    </p>

                                </div>

                            </div>

                            <!-- DEADLINE -->

                            <div class="task-date-row <?= $is_overdue ? 'overdue' : '' ?>">

                                <i class="fa-regular fa-calendar"></i>

                                <div>

                                    <span class="date-label">

                                        Deadline

                                    </span>

                                    <p>

                                        <?= e(
                                            date(
                                                "F j, Y",
                                                strtotime(
                                                    $task["deadline"]
                                                )
                                            )
                                        ) ?>

                                        <?php if ($is_overdue): ?>

                                            <span class="overdue-label">

                                                Overdue

                                            </span>

                                        <?php endif; ?>

                                    </p>

                                </div>

                            </div>

                            <!-- PRIORITY -->

                            <div class="task-date-row">

                                <i class="fa-solid fa-flag"></i>

                                <div>

                                    <span class="date-label">

                                        Priority

                                    </span>

                                    <p class="priority priority-<?= e($priority_class) ?>">

                                        <?= e($task["priority"]) ?>

                                    </p>

                                </div>

                            </div>

                        </div>

                        <hr class="task-divider">

                        <!-- =====================================
                             TASK ACTIONS
                        ====================================== -->

                        <div class="task-actions">

                            <!-- STATUS INDICATOR -->

                            <div class="task-state <?= e($status_class) ?>">

                                <span class="status-dot"></span>

                                <span>

                                    <?= e($task["status"]) ?>

                                </span>

                            </div>

                            <!-- VIEW TASK BUTTON -->

                            <a href="<?= e($details_url) ?>"
                               class="view-task-button btn outline">

                                <span>View task</span>

                                <i class="fa-solid fa-chevron-right"></i>

                            </a>

                        </div>

                    </section>

                <?php endforeach; ?>

                <!-- =====================================
                     EMPTY TASK STATE
                ====================================== -->

                <?php if (empty($tasks)): ?>

                    <section class="empty-task-card card">

                        <div class="empty-icon">

                            <i class="fa-solid fa-clipboard-list"></i>

                        </div>

                        <h2>No study tasks yet</h2>

                        <p>

                            Add a study task and start organizing
                            your academic activities.

                        </p>

                        <a href="<?= e($add_task_url) ?>"
                           class="add-task-button btn orange">

                            <i class="fa-solid fa-plus"></i>

                            <span>Add task</span>

                        </a>

                    </section>

                <?php endif; ?>

            </div>

        </main>

    </div>

    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script src="profile.js"></script>

    <script>

        /*
         * Support the existing Dashboard and Subjects
         * links that still use tasks.php#add.
         */

        if (window.location.hash === "#add") {

            window.location.replace(
                <?= json_encode(
                    $add_task_url,
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ) ?>
            );

        }

    </script>

</body>

</html>

<?php

$conn->close();

?>