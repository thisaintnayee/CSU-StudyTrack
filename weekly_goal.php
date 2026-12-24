
<?php

/* ==========================================
   CSU STUDYTRACK
   WEEKLY GOAL
========================================== */

require_once __DIR__ . "/config/database.php";

$wg_user_id = (int) ($_SESSION["user_id"] ?? 0);

$wg_total = 0;
$wg_completed = 0;
$wg_percentage = 0;
$wg_error = false;

/* ==========================================
   WEEKLY DATE RANGE
========================================== */

$wg_timezone = new DateTimeZone("Asia/Manila");

$wg_start = new DateTimeImmutable(
    "monday this week",
    $wg_timezone
);

$wg_start = $wg_start->setTime(0, 0, 0);

$wg_end = $wg_start->modify("+7 days");

$wg_start_date = $wg_start->format("Y-m-d H:i:s");
$wg_end_date = $wg_end->format("Y-m-d H:i:s");

/* ==========================================
   RETRIEVE WEEKLY TASKS
========================================== */

try {

    if ($wg_user_id > 0) {

        $wg_stmt = $conn->prepare(
            "SELECT
                COUNT(*) AS total_tasks,
                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'Completed'
                            THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS completed_tasks
             FROM tasks
             WHERE user_id = ?
             AND deadline >= ?
             AND deadline < ?"
        );

        $wg_stmt->bind_param(
            "iss",
            $wg_user_id,
            $wg_start_date,
            $wg_end_date
        );

        $wg_stmt->execute();

        $wg_stmt->bind_result(
            $wg_total,
            $wg_completed
        );

        $wg_stmt->fetch();

        $wg_stmt->close();

        $wg_total = (int) $wg_total;
        $wg_completed = (int) $wg_completed;

        $wg_percentage = $wg_total > 0
            ? (int) round(
                ($wg_completed / $wg_total) * 100
            )
            : 0;

    }

} catch (Throwable $exception) {

    $wg_error = true;

    error_log(
        "Weekly Goal Error: " .
        $exception->getMessage()
    );

}

?>

<!-- ==========================================
     WEEKLY GOAL WIDGET
========================================== -->

<div class="weekly-goal">

    <h4>

        <i class="fa-solid fa-bullseye"></i>

        Weekly goal

    </h4>

    <?php if ($wg_error): ?>

        <p>Weekly progress is unavailable.</p>

    <?php else: ?>

        <div class="bar"
             role="progressbar"
             aria-label="Weekly goal"
             aria-valuemin="0"
             aria-valuemax="100"
             aria-valuenow="<?= $wg_percentage ?>">

            <span
                style="width: <?= $wg_percentage ?>%;"
            ></span>

        </div>

        <p>

            You're <?= $wg_percentage ?>%
            of the way there.

        </p>

    <?php endif; ?>

    <a href="logout.php">

        <i class="fa-solid fa-right-from-bracket"></i>

        <span>Log out</span>

    </a>

</div>
