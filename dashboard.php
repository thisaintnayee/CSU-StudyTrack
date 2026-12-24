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

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* ========================================
   DYNAMIC GREETING
======================================== */

$first_name = explode(" ", trim($full_name))[0];

$hour = (int) date("H");

if ($hour < 12) {
    $greeting = "Good morning";
} elseif ($hour < 18) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

$current_date = date("l, F j");

/* ========================================
   COUNT UNFINISHED TASKS
======================================== */

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS pending
     FROM tasks
     WHERE user_id = ?
     AND status IN ('Incomplete', 'In Progress')"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result()->fetch_assoc();

$pending_tasks = (int) $result["pending"];

$stmt->close();

/* ========================================
   WEEKLY PROGRESS
======================================== */

$week_start = date(
    "Y-m-d",
    strtotime("monday this week")
);

$week_end = date(
    "Y-m-d",
    strtotime("monday next week")
);

$stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,

        COALESCE(
            SUM(
                CASE WHEN status = 'Completed'
                THEN 1 ELSE 0 END
            ), 0
        ) AS completed

     FROM tasks

     WHERE user_id = ?
     AND deadline >= ?
     AND deadline < ?"
);

$stmt->bind_param(
    "iss",
    $user_id,
    $week_start,
    $week_end
);

$stmt->execute();

$weekly_stats = $stmt->get_result()->fetch_assoc();

$weekly_total = (int) $weekly_stats["total"];

$weekly_completed = (int) $weekly_stats["completed"];

$weekly_pending = $weekly_total - $weekly_completed;

$progress = $weekly_total > 0
    ? (int) round(($weekly_completed / $weekly_total) * 100)
    : 0;

$stmt->close();

/* ========================================
   RETRIEVE UPCOMING TASKS
======================================== */

$stmt = $conn->prepare(
    "SELECT
        tasks.task_id,
        tasks.task_title,
        tasks.description,
        tasks.deadline,
        tasks.study_schedule,
        tasks.priority,
        tasks.status,
        tasks.subject_id,
        subjects.subject_name

     FROM tasks

     LEFT JOIN subjects
        ON tasks.subject_id = subjects.subject_id
        AND tasks.user_id = subjects.user_id

     WHERE tasks.user_id = ?
     AND tasks.status IN ('Incomplete', 'In Progress')

     ORDER BY
        tasks.deadline ASC,
        tasks.task_id ASC

     LIMIT 4"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$upcoming_tasks = $stmt->get_result()->fetch_all(
    MYSQLI_ASSOC
);

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | CSU StudyTrack</title>

    <!-- DASHBOARD CSS -->

    <link rel="stylesheet"
          href="dashboard.css?v=<?= filemtime(__DIR__ . '/dashboard.css') ?>">

    <!-- FONT AWESOME -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- WEBSITE LOGO -->

    <link rel="icon" href="logo.png.png">
	<?php include_once __DIR__ . '/header_photo.php'; ?>
    
    <script src="studytrack-mobile.js?v=6" defer></script>
    
</head>

<body class="dashboard-page">

    <!-- =====================================
         SIDEBAR
    ====================================== -->

    <aside class="sidebar dark">

        <!-- BRAND -->

        <div class="brand">

            <img src="logo.png.png" alt="CSU Logo">

            <div>

                <h3>CSU</h3>

                <small>STUDY TRACK</small>

            </div>

        </div>

        <!-- SHARED NAVIGATION -->

        <?php require __DIR__ . "/navigation.php"; ?>

        <!-- WEEKLY GOAL -->

        <div class="weekly-goal">

            <h4>

                <i class="fa-solid fa-bullseye"></i>

                Weekly goal

            </h4>

            <div class="bar"
                 role="progressbar"
                 aria-label="Weekly goal"
                 aria-valuenow="<?= $progress ?>"
                 aria-valuemin="0"
                 aria-valuemax="100">

                <span style="width: <?= $progress ?>%;"></span>

            </div>

            <p>

                You're <?= $progress ?>% of the way there.

            </p>

            <a href="logout.php">

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>Log out</span>

            </a>

        </div>

    </aside>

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

                    YOUR WORKSPACE

                </div>

                <h2>Dashboard</h2>

            </div>

            <!-- USER PROFILE -->

            <div class="profile-container">

                <button class="profile-button"
                        type="button"
                        onclick="toggleProfile()"
                        aria-expanded="false"
                        aria-controls="profileDropdown">

                    <span class="profile-avatar">

                        <?= e(strtoupper(substr($full_name, 0, 1))) ?>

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

                            <?= e(strtoupper(substr($full_name, 0, 1))) ?>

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

            <div class="dashboard-grid">

                <!-- =====================================
                     GREETING CARD
                ====================================== -->

                <section class="hero dark">

                    <div class="date">

                        <?= e($current_date) ?>

                    </div>

                    <h1>

                        <?= e($greeting) ?>,
                        <?= e($first_name) ?>.

                    </h1>

                    <p>

                        <?php if ($pending_tasks > 0): ?>

                            You have <?= $pending_tasks ?>

                            <?= $pending_tasks === 1
                                ? "task"
                                : "tasks" ?>

                            ahead. Keep your momentum going.

                        <?php else: ?>

                            You're all caught up!
                            Keep up the great work.

                        <?php endif; ?>

                    </p>

                    <!-- ADD STUDY TASK -->

                    <a href="tasks.php#add"
                       class="btn orange">

                        <i class="fa-solid fa-plus"></i>

                        <span>Add study task</span>

                    </a>

                </section>

                <!-- =====================================
                     WEEKLY STATISTICS
                ====================================== -->

                <section class="card weekly-card">

                    <div class="eyebrow">

                        THIS WEEK

                    </div>

                    <h1 class="stat">

                        <?= $progress ?>%

                    </h1>

                    <div class="bar"
                         role="progressbar"
                         aria-label="Weekly progress"
                         aria-valuenow="<?= $progress ?>"
                         aria-valuemin="0"
                         aria-valuemax="100">

                        <span style="width: <?= $progress ?>%;"></span>

                    </div>

                    <div class="split">

                        <p>

                            <?= $weekly_completed ?> completed

                        </p>

                        <p>

                            <?= $weekly_pending ?> pending

                        </p>

                    </div>

                </section>

                <!-- =====================================
                     UPCOMING TASKS
                ====================================== -->

                <section class="card upcoming-card">

                    <div class="eyebrow green">

                        NEXT UP

                    </div>

                    <div class="split upcoming-header">

                        <h2>Upcoming tasks</h2>

                        <a href="tasks.php" class="accent">

                            <span>View all</span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                    <!-- UPCOMING TASK LIST -->

                    <div class="upcoming-list">

                        <?php if (!empty($upcoming_tasks)): ?>

                            <?php foreach ($upcoming_tasks as $task): ?>

                                <?php

                                $deadline_timestamp = strtotime(
                                    $task["deadline"]
                                );

                                $deadline_month = date(
                                    "M",
                                    $deadline_timestamp
                                );

                                $deadline_day = date(
                                    "j",
                                    $deadline_timestamp
                                );

                                $priority_class = strtolower(
                                    $task["priority"] ?? "Medium"
                                );

                                $status_class = strtolower(
                                    str_replace(
                                        " ",
                                        "-",
                                        $task["status"]
                                    )
                                );

                                $is_overdue = date(
                                    "Y-m-d",
                                    $deadline_timestamp
                                ) < date("Y-m-d");

                                $task_url = !empty($task["subject_id"])
                                    ? "tasks.php?subject_id=" . (int) $task["subject_id"]
                                    : "tasks.php";

                                ?>

                                <a class="upcoming-task"
                                   href="<?= e($task_url) ?>">

                                    <!-- CALENDAR DATE INDICATOR -->

                                    <div class="upcoming-icon task-date <?= $is_overdue ? 'overdue-date' : '' ?>">

                                        <span class="task-month">

                                            <?= e(strtoupper($deadline_month)) ?>

                                        </span>

                                        <strong class="task-day">

                                            <?= e($deadline_day) ?>

                                        </strong>

                                    </div>

                                    <!-- TASK INFORMATION -->

                                    <div class="upcoming-info">

                                        <h3>

                                            <?= e($task["task_title"]) ?>

                                        </h3>

                                        <p class="upcoming-subject">

                                            <?= e(
                                                $task["subject_name"]
                                                ?? "No subject"
                                            ) ?>

                                            <?php if (!empty($task["study_schedule"])): ?>

                                                <span class="schedule-separator">
                                                    &middot;
                                                </span>

                                                <?= date(
                                                    "g:i A",
                                                    strtotime(
                                                        $task["study_schedule"]
                                                    )
                                                ) ?>

                                            <?php endif; ?>

                                        </p>

                                        <!-- DEADLINE -->

                                        <p class="upcoming-deadline <?= $is_overdue ? 'overdue' : '' ?>">

                                            <i class="fa-regular fa-calendar"></i>

                                            Due:

                                            <?= date(
                                                "M j, Y",
                                                $deadline_timestamp
                                            ) ?>

                                            <?php if ($is_overdue): ?>

                                                <span>

                                                    &mdash; Overdue

                                                </span>

                                            <?php endif; ?>

                                        </p>

                                    </div>

                                    <!-- PRIORITY AND STATUS -->

                                    <div class="upcoming-details">

                                        <span class="upcoming-priority priority-<?= e($priority_class) ?>">

                                            <?= e($task["priority"] ?? "Medium") ?>

                                        </span>

                                        <span class="upcoming-status <?= e($status_class) ?>">

                                            <?= e($task["status"]) ?>

                                        </span>

                                    </div>

                                    <i class="fa-solid fa-chevron-right upcoming-arrow"></i>

                                </a>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <!-- EMPTY STATE -->

                            <div class="upcoming-empty">

                                <div class="empty-icon">

                                    <i class="fa-regular fa-calendar-check"></i>

                                </div>

                                <h3>No upcoming tasks</h3>

                                <p>

                                    You're all caught up!
                                    Add a study task to organize
                                    your academic activities.

                                </p>

                                <a href="tasks.php#add"
                                   class="btn orange">

                                    <i class="fa-solid fa-plus"></i>

                                    <span>Add study task</span>

                                </a>

                            </div>

                        <?php endif; ?>

                    </div>

                </section>

                <!-- =====================================
                     STUDY TIP
                ====================================== -->

                <section class="card tip">

                    <div class="icon-box">

                        <i class="fa-solid fa-book-open"></i>

                    </div>

                    <h2>Study tip</h2>

                    <p>

                        Break large assignments into
                        25-minute focus sessions for
                        steady progress.

                    </p>

                    <div class="eyebrow">

                        SMALL STEPS, BIG WINS

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- PROFILE JAVASCRIPT -->

    <script src="profile.js"></script>

</body>

</html>

<?php

$conn->close();

?>