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

function validDate($value) {

    $date = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $value
    );

    return $date !== false &&
           $date->format("Y-m-d") === $value;
}

/* ========================================
   RETRIEVE SELECTED TASK
======================================== */

$stmt = $conn->prepare(
    "SELECT
        tasks.task_id,
        tasks.task_title,
        tasks.description,
        tasks.subject_id,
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
   EXISTING TASK INFORMATION
======================================== */

$task_title = $task["task_title"];

$description = $task["description"] ?? "";

$subject_id = (int) $task["subject_id"];

$new_subject = "";

$status = $task["status"];

$priority = $task["priority"] ?? "Medium";

/* ========================================
   FORMAT EXISTING SCHEDULE
======================================== */

$scheduled_date = "";
$scheduled_time = "";

if (
    !empty($task["study_schedule"]) &&
    substr($task["study_schedule"], 0, 10)
        !== "0000-00-00"
) {

    $schedule_timestamp =
        strtotime($task["study_schedule"]);

    if ($schedule_timestamp !== false) {

        $scheduled_date = date(
            "Y-m-d",
            $schedule_timestamp
        );

        $scheduled_time = date(
            "H:i",
            $schedule_timestamp
        );
    }
}

/* ========================================
   FORMAT EXISTING DEADLINE
======================================== */

$deadline = "";

if (
    !empty($task["deadline"]) &&
    substr($task["deadline"], 0, 10)
        !== "0000-00-00"
) {

    $deadline_timestamp =
        strtotime($task["deadline"]);

    if ($deadline_timestamp !== false) {

        $deadline = date(
            "Y-m-d",
            $deadline_timestamp
        );
    }
}

/* ========================================
   RETRIEVE USER SUBJECTS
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
   PROCESS EDIT TASK FORM
======================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !is_string($_POST["csrf_token"] ?? null) ||
        !hash_equals(
            $csrf_token,
            $_POST["csrf_token"]
        )
    ) {

        http_response_code(403);
        exit("Invalid request.");
    }

    /* ========================================
       RETRIEVE FORM VALUES
    ======================================== */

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

    $status =
        $_POST["status"] ?? "Incomplete";

    $priority =
        $_POST["priority"] ?? "Medium";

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
       ALLOWED STATUS AND PRIORITY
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

    /* ========================================
       FORM VALIDATION
    ======================================== */

    if ($task_title === "") {

        $error =
            "Please enter a task title.";

    } elseif (mb_strlen($task_title) > 150) {

        $error =
            "Task title must not exceed 150 characters.";

    } elseif (
        $subject_id === 0 ||
        $subject_id < -1
    ) {

        $error =
            "Please select a valid subject.";

    } elseif (
        $subject_id === -1 &&
        $new_subject === ""
    ) {

        $error =
            "Please enter the new subject name.";

    } elseif (
        $subject_id === -1 &&
        mb_strlen($new_subject) > 100
    ) {

        $error =
            "Subject name must not exceed 100 characters.";

    } elseif (!in_array(
        $status,
        $allowed_status,
        true
    )) {

        $error =
            "Invalid task status.";

    } elseif (!in_array(
        $priority,
        $allowed_priority,
        true
    )) {

        $error =
            "Invalid priority level.";

    } elseif (
        $scheduled_date !== "" &&
        !validDate($scheduled_date)
    ) {

        $error =
            "Please select a valid study date.";

    } elseif (
        $scheduled_date !== "" &&
        !preg_match(
            '/^([01][0-9]|2[0-3]):[0-5][0-9]$/',
            $scheduled_time
        )
    ) {

        $error =
            "Please select a valid study time.";

    } elseif (
        $scheduled_date === "" &&
        $scheduled_time !== ""
    ) {

        $error =
            "Please select a study date.";

    } elseif (!validDate($deadline)) {

        $error =
            "Please select a valid deadline.";

    } elseif (
        $scheduled_date !== "" &&
        $deadline < $scheduled_date
    ) {

        $error =
            "The deadline must be on or after your scheduled study date.";
    }

    /* ========================================
       UPDATE DATABASE
    ======================================== */

    if ($error === "") {

        $study_schedule = null;

        if ($scheduled_date !== "") {

            $study_schedule =
                $scheduled_date . " " .
                $scheduled_time . ":00";
        }

        $transaction_started = false;

        try {

            $conn->begin_transaction();

            $transaction_started = true;

            /* ========================================
               LOCK USER RECORD
            ======================================== */

            $stmt = $conn->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param(
                "i",
                $user_id
            );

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
               VERIFY TASK OWNERSHIP
            ======================================== */

            $stmt = $conn->prepare(
                "SELECT task_id
                 FROM tasks
                 WHERE task_id = ?
                 AND user_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param(
                "ii",
                $task_id,
                $user_id
            );

            $stmt->execute();

            $locked_task = $stmt
                ->get_result()
                ->fetch_assoc();

            $stmt->close();

            if (!$locked_task) {

                throw new RuntimeException(
                    "Task no longer exists."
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
                   VERIFY EXISTING SUBJECT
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
                        "Invalid subject."
                    );
                }

                $saved_subject_id = $subject_id;
            }

            /* ========================================
               UPDATE EXISTING TASK
            ======================================== */

            $stmt = $conn->prepare(
                "UPDATE tasks

                 SET
                    subject_id = ?,
                    task_title = ?,
                    description = ?,
                    study_schedule = ?,
                    deadline = ?,
                    status = ?,
                    priority = ?

                 WHERE task_id = ?
                 AND user_id = ?"
            );

            $stmt->bind_param(
                "issssssii",
                $saved_subject_id,
                $task_title,
                $description,
                $study_schedule,
                $deadline,
                $status,
                $priority,
                $task_id,
                $user_id
            );

            $stmt->execute();

            $stmt->close();

            /* ========================================
               COMMIT TRANSACTION
            ======================================== */

            $conn->commit();

            $transaction_started = false;

            /* SUCCESS MESSAGE */

            $_SESSION["task_detail_success"] =
                "Study task updated successfully!";

            /* RETURN TO TASK DETAILS */

            header(
                "Location: task_details.php?id=" .
                $task_id
            );

            exit();

        } catch (Throwable $exception) {

            if ($transaction_started) {

                $conn->rollback();
            }

            error_log(
                $exception->getMessage()
            );

            $error =
                "Unable to update your study task. Please try again.";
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

    <title>Edit Task | CSU StudyTrack</title>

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

                    UPDATE YOUR PLAN

                </div>

                <h2>Edit task</h2>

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

            <div class="form-wrapper">

                <!-- =====================================
                     BACK LINK
                ====================================== -->

                <a href="task_details.php?id=<?= $task_id ?>"
                   class="back-link"
                   style="margin-bottom: 24px;">

                    <i class="fa-solid fa-arrow-left"></i>

                    <span>Back to task details</span>

                </a>

                <!-- =====================================
                     FORM HEADING
                ====================================== -->

                <div class="form-heading">

                    <div class="eyebrow green">

                        STAY FLEXIBLE

                    </div>

                    <h1>Edit study task</h1>

                    <p>

                        Update your task information,
                        adjust your schedule, and keep
                        your study plan on track.

                    </p>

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
                     EDIT TASK FORM CARD
                ====================================== -->

                <section class="card form-card">

                    <!-- =====================================
                         CURRENT TASK SUMMARY
                    ====================================== -->

                    <div class="schedule-preview">

                        <i class="fa-solid fa-pen-to-square"></i>

                        <div>

                            <p>Editing task</p>

                            <h3>

                                <?= e($task["task_title"]) ?>

                            </h3>

                            <p>

                                <?= e(
                                    $task["subject_name"]
                                    ?? "No subject"
                                ) ?>

                            </p>

                        </div>

                    </div>

                    <!-- =====================================
                         EDIT FORM
                    ====================================== -->

                    <form method="POST"
                          action="edit_task.php?id=<?= $task_id ?>"
                          class="task-form"
                          id="editTaskForm">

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
                                   maxlength="150"
                                   placeholder="Enter task title"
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
                                      placeholder="Describe your study task"><?= e($description) ?></textarea>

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
                                   placeholder="Enter new subject"
                                   value="<?= e($new_subject) ?>">

                            <small>

                                The new subject will appear
                                on your Subjects page
                                after saving the changes.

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
                             SCHEDULE SECTION
                        ====================================== -->

                        <hr style="
                            width: 100%;
                            border: none;
                            border-top: 1px solid #173e2e18;
                        ">

                        <div>

                            <h3 style="
                                color: var(--green-dark);
                                font-size: 18px;
                                margin-bottom: 8px;
                            ">

                                <i class="fa-regular fa-calendar"></i>

                                Schedule &amp; deadline

                            </h3>

                            <p style="
                                color: var(--text-muted);
                                font-size: 13px;
                                line-height: 1.6;
                            ">

                                Adjust your study time and
                                target completion date.

                            </p>

                        </div>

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
                                       value="<?= e($scheduled_date) ?>">

                            </div>

                            <!-- SCHEDULED TIME -->

                            <div class="form-group">

                                <label for="scheduled_time">

                                    Scheduled time

                                </label>

                                <input type="time"
                                       id="scheduled_time"
                                       name="scheduled_time"
                                       value="<?= e($scheduled_time) ?>">

                            </div>

                        </div>

                        <small class="form-help">

                            Leave both schedule fields empty
                            if you do not want to set a study schedule.

                        </small>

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

                            <!-- CANCEL BUTTON -->

                            <a href="task_details.php?id=<?= $task_id ?>"
                               class="btn outline">

                                <i class="fa-solid fa-arrow-left"></i>

                                <span>Cancel</span>

                            </a>

                            <!-- SAVE CHANGES BUTTON -->

                            <button type="submit"
                                    id="saveChangesButton"
                                    class="btn orange save-task-button">

                                <i class="fa-solid fa-check"></i>

                                <span>Save changes</span>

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
         EDIT TASK JAVASCRIPT
    ====================================== -->

    <script>

        /* ========================================
           NEW SUBJECT INPUT
        ======================================== */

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

        /* ========================================
           SCHEDULE VALIDATION
        ======================================== */

        const scheduledDate =
            document.getElementById("scheduled_date");

        const scheduledTime =
            document.getElementById("scheduled_time");

        const deadline =
            document.getElementById("deadline");

        function updateDeadline() {

            deadline.min =
                scheduledDate.value;

            scheduledTime.required =
                scheduledDate.value !== "";

            scheduledDate.required =
                scheduledTime.value !== "";

        }

        scheduledDate.addEventListener(
            "change",
            updateDeadline
        );

        scheduledTime.addEventListener(
            "change",
            updateDeadline
        );

        updateDeadline();

        /* ========================================
           FORM SUBMISSION
        ======================================== */

        const editTaskForm =
            document.getElementById("editTaskForm");

        const saveChangesButton =
            document.getElementById("saveChangesButton");

        editTaskForm.addEventListener(
            "submit",
            function(event) {

                if (
                    scheduledDate.value &&
                    !scheduledTime.value
                ) {

                    event.preventDefault();

                    alert(
                        "Please select a scheduled study time."
                    );

                    return;
                }

                if (
                    !scheduledDate.value &&
                    scheduledTime.value
                ) {

                    event.preventDefault();

                    alert(
                        "Please select a scheduled study date."
                    );

                    return;
                }

                if (
                    scheduledDate.value &&
                    deadline.value < scheduledDate.value
                ) {

                    event.preventDefault();

                    alert(
                        "The deadline must be on or after your scheduled study date."
                    );

                    return;
                }

                saveChangesButton.disabled = true;

                saveChangesButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Saving changes...';

            }
        );

    </script>

</body>

</html>

<?php

$conn->close();

?>