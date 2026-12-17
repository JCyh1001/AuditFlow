<?php

require_once __DIR__ . '/../authentication/auth.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection failed.");
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function valid_date($date) {

    if (!$date) {
        return false;
    }

    $d = DateTime::createFromFormat('Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

function redirect_with($message, $type = 'success') {

    $_SESSION['deadline_message'] = $message;
    $_SESSION['deadline_message_type'] = $type;

    header("Location: index.php");
    exit;
}

function page_header($title) {

    $fullName = $_SESSION['full_name'] ?? 'User';

    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>

        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>AuditFlow | <?= h($title) ?></title>

        <link rel="stylesheet" href="../assets/style.css?v=3">

    </head>

    <body>

    <!-- Sidebar -->
    <div class="sidebar">

    <div class="logo">
        AuditFlow
    </div>

    <div class="logo-sub">
        Audit & Tax Management System
    </div>

    <div class="menu">

        <div class="menu-title">
            Main Menu
        </div>

        <a href="../index.php">
            ▦ Dashboard
        </a>

        <a href="../clients/leads.php">
            ♧ Leads
        </a>

        <a href="../clients/clients.php">
            ▣ Clients
        </a>

        <div class="menu-title">
            Management
        </div>

        <a href="../engagements/engagements.php">
            ▤ Engagements
        </a>

        <a href="../staff_planner/planner.php">
            ♙ Staff Planning
        </a>

        <a href="../timesheets/timesheets.php">
            ◷ Timesheets
        </a>

        <a href="../tax_deadlines/index.php"class="active">
            ▣ Tax Deadlines
        </a>

    </div>

</div>
    </div>


    <!-- Main Content -->
    <main class="main">

        <!-- Topbar -->
        <div class="topbar">

            <div class="leads-topbar-heading">

                <h1><?= h($title) ?></h1>

            </div>

            <div class="user-info">

                <div class="leads-user-details">
                    <?= h($fullName) ?>
                </div>

                <a href="../authentication/logout.php" class="logout-btn">
                    Logout
                </a>

            </div>

        </div>

    <?php
}


function refresh_deadline_status() {

    global $conn;

    $conn->query("
        UPDATE tax_deadlines

        SET status = CASE

            WHEN due_date < CURDATE()
                THEN 'Overdue'

            ELSE 'Upcoming'

        END

        WHERE status <> 'Completed'
    ");
}


function page_footer() {

    ?>

        <div class="leads-copyright">
            © <?= date('Y') ?> AuditFlow. All rights reserved.
        </div>

    </main>

    </body>
    </html>

    <?php
}