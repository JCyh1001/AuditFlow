<?php

require_once __DIR__ . "/authentication/auth.php";
requireLogin();

require_once __DIR__ . "/config/database.php";

// Logged-in User
$fullName = $_SESSION["full_name"] ?? "User";
$role = $_SESSION["role"] ?? "Staff";

// Dashboard Statistics
$totalClients = $conn->query(
    "SELECT COUNT(*) AS total FROM clients"
)->fetch_assoc()['total'];

$totalLeads = $conn->query(
    "SELECT COUNT(*) AS total FROM leads"
)->fetch_assoc()['total'];

$activeEngagements = $conn->query("
    SELECT COUNT(*) AS total
    FROM engagements
    WHERE status IN ('Planning', 'In Progress')
")->fetch_assoc()['total'];

$activeStaff = $conn->query("
    SELECT COUNT(*) AS total
    FROM staff
    WHERE status = 'Active'
")->fetch_assoc()['total'];

// Recent Leads
$recentLeads = $conn->query("
    SELECT lead_id, company_name, contact_person, status, created_at
    FROM leads
    ORDER BY created_at DESC
    LIMIT 5
");

// Secure Output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AuditFlow | Dashboard</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --primary: #3157d5;
            --sidebar: #172b4d;
            --background: #f5f7fa;
            --white: #ffffff;
            --text: #24324a;
            --muted: #8491a5;
            --border: #e8edf3;
        }

        body {
            font-family: Arial, sans-serif;
            background: var(--background);
            color: var(--text);
        }

        /* =========================
           SIDEBAR
        ========================= */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 245px;
            height: 100vh;
            padding: 27px 18px;
            background: var(--sidebar);
            color: white;
            overflow-y: auto;
        }

        .logo {
            font-size: 23px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .logo-sub {
            color: #aebbd0;
            font-size: 11px;
            line-height: 1.5;
            margin-bottom: 32px;
        }

        .menu-title {
            color: #9eacc2;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 22px 10px 10px;
            text-transform: uppercase;
        }

        .menu a {
            display: flex;
            align-items: center;
            min-height: 42px;
            padding: 10px 13px;
            margin-bottom: 5px;
            border-radius: 7px;
            color: #c4cede;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #29466f;
            color: white;
        }

        .coming-soon {
            margin-left: auto;
            font-size: 9px;
            background: #334966;
            color: #dce5f2;
            padding: 4px 6px;
            border-radius: 5px;
        }

        /* =========================
           MAIN CONTENT
        ========================= */

        .main {
            margin-left: 245px;
            min-height: 100vh;
            padding: 27px 32px;
            display: flex;
            flex-direction: column;
        }

        /* =========================
           TOPBAR
        ========================= */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .topbar h1 {
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .subtitle {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-details {
            text-align: right;
        }

        .user-name {
            font-size: 13px;
            font-weight: 700;
        }

        .user-role {
            font-size: 11px;
            color: var(--muted);
            margin-top: 4px;
        }

        .logout-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 0 16px;
            background: #dc2626;
            color: white;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: 0.2s;
        }

        .logout-btn:hover {
            background: #b91c1c;
        }

        /* =========================
           STATISTICS
        ========================= */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 24px;
        }

        .stat-card {
            min-height: 125px;
            padding: 19px 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 9px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.025);
            transition: 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 13px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: 700;
            color: var(--text);
        }

        .stat-note {
            font-size: 11px;
            color: #9aa5b5;
            margin-top: 6px;
        }

        /* =========================
           CONTENT GRID
        ========================= */

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.8fr) minmax(260px, 1fr);
            gap: 18px;
            align-items: start;
        }

        .card {
            min-width: 0;
            padding: 21px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 9px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.025);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 17px;
        }

        .card-header h2 {
            font-size: 16px;
            font-weight: 700;
        }

        .view-link {
            color: var(--primary);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .view-link:hover {
            color: #2445b5;
        }

        /* =========================
           TABLE
        ========================= */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            padding: 12px 10px;
            background: #f8fafc;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 13px 10px;
            font-size: 12px;
            color: #46536c;
            border-bottom: 1px solid #edf0f4;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #fafbfc;
        }

        /* =========================
           STATUS BADGE
        ========================= */

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            background: #edf2ff;
            color: var(--primary);
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge.converted {
            background: #dcfce7;
            color: #15803d;
        }

        .badge.rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* =========================
           QUICK ACTIONS
        ========================= */

        .quick-action {
            display: block;
            padding: 14px;
            margin-bottom: 10px;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--text);
            text-decoration: none;
            transition: 0.2s;
        }

        .quick-action:hover {
            background: #f8faff;
            border-color: var(--primary);
        }

        .quick-action strong {
            display: block;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .quick-action span {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.5;
        }

        /* =========================
           EMPTY STATE
        ========================= */

        .empty {
            text-align: center;
            color: var(--muted);
            padding: 25px;
        }

        /* =========================
           FOOTER
        ========================= */

        .footer {
            margin-top: auto;
            padding-top: 25px;
            text-align: center;
            color: #9aa5b5;
            font-size: 11px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 1200px) {

            .main {
                padding: 25px;
            }

            .stats {
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .content-grid {
                grid-template-columns: minmax(0, 1.5fr) minmax(230px, 1fr);
            }

        }

        @media (max-width: 950px) {

            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 700px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }

        }

        @media (max-width: 420px) {

            .stats {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

    <div class="logo">AuditFlow</div>

    <div class="logo-sub">
        Audit & Tax Management System
    </div>

    <div class="menu">

        <div class="menu-title">Main Menu</div>

        <a href="index.php" class="active">
            ▦ Dashboard
        </a>

        <a href="clients/leads.php">
            ♧ Leads
        </a>

        <a href="clients/clients.php">
            ▣ Clients
        </a>

        <div class="menu-title">Management</div>

        <a href="engagements/edit_engagement.php">
            ▤ Engagements
        </a>

        <a href="staff_planner/planner.php">
            ♙ Staff Planning
        </a>

        <a href="timesheets/timesheets.php">
            ◷ Timesheets
        </a>

        <a href="tax_deadlines/tax_deadlines.php">
            ▣ Tax Deadlines
            <span class="coming-soon">Soon</span>
        </a>

    </div>

</div>


<!-- =========================
     MAIN DASHBOARD
========================= -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <h1>Dashboard</h1>

            <p class="subtitle">
                Welcome back, <?php echo e($fullName); ?>!
                Here is your business overview.
            </p>

        </div>

        <div class="user-info">

            <div class="user-details">

                <div class="user-name">
                    <?php echo e($fullName); ?>
                </div>

                <div class="user-role">
                    <?php echo e($role); ?>
                </div>

            </div>

            <a
                href="authentication/logout.php"
                class="logout-btn"
                onclick="return confirm('Are you sure you want to logout?');"
            >
                Logout
            </a>

        </div>

    </div>


    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-label">
                Total Clients
            </div>

            <div class="stat-number">
                <?php echo e($totalClients); ?>
            </div>

            <div class="stat-note">
                Registered clients
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-label">
                Total Leads
            </div>

            <div class="stat-number">
                <?php echo e($totalLeads); ?>
            </div>

            <div class="stat-note">
                Potential clients
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-label">
                Active Engagements
            </div>

            <div class="stat-number">
                <?php echo e($activeEngagements); ?>
            </div>

            <div class="stat-note">
                Planning and in progress
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-label">
                Active Staff
            </div>

            <div class="stat-number">
                <?php echo e($activeStaff); ?>
            </div>

            <div class="stat-note">
                Active team members
            </div>

        </div>

    </div>


    <!-- RECENT LEADS AND QUICK ACTIONS -->

    <div class="content-grid">

        <!-- RECENT LEADS -->

        <div class="card">

            <div class="card-header">

                <h2>Recent Leads</h2>

                <a href="clients/leads.php" class="view-link">
                    View All →
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Company</th>
                            <th>Contact Person</th>
                            <th>Status</th>
                            <th>Date Added</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($recentLeads && $recentLeads->num_rows > 0): ?>

                        <?php while ($lead = $recentLeads->fetch_assoc()): ?>

                            <?php

                            $statusClass = '';

                            if ($lead['status'] === 'Converted') {
                                $statusClass = 'converted';
                            } elseif ($lead['status'] === 'Rejected') {
                                $statusClass = 'rejected';
                            }

                            ?>

                            <tr>

                                <td>
                                    <?php echo e($lead['company_name']); ?>
                                </td>

                                <td>
                                    <?php echo e($lead['contact_person'] ?: '-'); ?>
                                </td>

                                <td>

                                    <span class="badge <?php echo e($statusClass); ?>">
                                        <?php echo e($lead['status']); ?>
                                    </span>

                                </td>

                                <td>

                                    <?php

                                    echo $lead['created_at']
                                        ? date("d M Y", strtotime($lead['created_at']))
                                        : '-';

                                    ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4" class="empty">
                                No leads available yet.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- QUICK ACTIONS -->

        <div class="card">

            <div class="card-header">

                <h2>Quick Actions</h2>

            </div>


            <a href="clients/add_lead.php" class="quick-action">

                <strong>＋ Add New Lead</strong>

                <span>
                    Register a potential client
                </span>

            </a>


            <a href="clients/leads.php" class="quick-action">

                <strong>▤ Manage Leads</strong>

                <span>
                    View and update lead information
                </span>

            </a>


            <a href="clients/clients.php" class="quick-action">

                <strong>▣ View Clients</strong>

                <span>
                    Manage registered client records
                </span>

            </a>

        </div>

    </div>


    <!-- FOOTER -->

    <div class="footer">

        AuditFlow © <?php echo date("Y"); ?>
        | Audit & Tax Management System

    </div>

</div>

</body>
</html>