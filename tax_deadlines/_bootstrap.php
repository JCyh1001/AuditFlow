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

        <link rel="stylesheet" href="tax_deadline.css">

    </head>

    <body>

    <div class="app-shell">

        <aside class="sidebar">

            <div class="brand">
                Audit<span>Flow</span>
            </div>

            <div class="side-caption">
                AUDIT & TAX MANAGEMENT
            </div>

            <a class="side-link" href="../index.php">
                Dashboard
            </a>

            <a class="side-link" href="../clients/leads.php">
                Leads
            </a>

            <a class="side-link" href="../clients/clients.php">
                Clients
            </a>

            <a class="side-link" href="../engagements/edit_engagement.php">
                Engagements
            </a>

            <a class="side-link" href="../staff_planner/planner.php">
                Staff Planning
            </a>

            <a class="side-link" href="../timesheets/timesheets.php">
                Timesheets
            </a>

            <a class="side-link active" href="index.php">
                Tax Deadlines
            </a>

            <div class="side-footer">
                AuditFlow Management System
            </div>

        </aside>

        <main class="main-content">

            <div class="topbar">

                <div>
                    <div class="eyebrow">TAX MANAGEMENT</div>

                    <h1><?= h($title) ?></h1>
                </div>

                <div class="user-chip">
                    <?= h($fullName) ?>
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

        </main>

    </div>

    </body>

    </html>

    <?php
}