<?php

/* ========================================
   DETECT CURRENT PAGE
======================================== */

$current_page = basename($_SERVER["SCRIPT_NAME"]);

/* ========================================
   NAVIGATION ITEMS
======================================== */

$navigation = [
    [
        "url" => "dashboard.php",
        "icon" => "fa-house",
        "label" => "Dashboard",
        "pages" => [
            "dashboard.php"
        ]
    ],

    [
        "url" => "subjects.php",
        "icon" => "fa-book-open",
        "label" => "Subjects",
        "pages" => [
            "subjects.php"
        ]
    ],

    [
        "url" => "tasks.php",
        "icon" => "fa-list-check",
        "label" => "Tasks",
        "pages" => [
            "tasks.php",
            "add_task.php",
            "schedule.php",
            "task_details.php",
            "edit_task.php"
        ]
    ],

    [
        "url" => "progress.php",
        "icon" => "fa-chart-simple",
        "label" => "Progress",
        "pages" => [
            "progress.php"
        ]
    ]
];

?>

<!-- =====================================
     SIDEBAR NAVIGATION
====================================== -->

<nav class="nav-menu" aria-label="Main navigation">

    <?php foreach ($navigation as $item): ?>

        <?php

        $is_active = in_array(
            $current_page,
            $item["pages"],
            true
        );

        ?>

        <a href="<?= $item["url"] ?>"
           class="nav-link <?= $is_active ? 'active' : '' ?>"
           <?= $is_active ? 'aria-current="true"' : '' ?>>

            <i class="fa-solid <?= $item["icon"] ?>"
               aria-hidden="true"></i>

            <span><?= $item["label"] ?></span>

        </a>

    <?php endforeach; ?>

</nav>