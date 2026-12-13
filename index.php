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

// Secure output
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

        body {
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #172b4d;
        }

        /* Sidebar */

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #172b4d;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 30px 20px;
            overflow-y: auto;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .logo-sub {
            color: #aebbd0;
            font-size: 12px;
            margin-bottom: 40px;
        }

        .menu-title {
            color: #9eacc2;
            font-size: 11px;
            margin: 25px 10px 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .menu a {
            display: block;
            color: #dce5f2;
            text-decoration: none;
            padding: 13px 14px;
            border-radius: 8px;
            margin-bottom: 6px;
            font-size: 14px;
        }

        .menu a:hover,
        .menu a.active {
            background: #29466f;
            color: white;
        }

        /* Main Content */

        .main {
            margin-left: 240px;
            padding: 35px;
        }

        /* Topbar */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            gap: 15px;
        }

        .topbar h1 {
            font-size: 27px;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #718096;
            font-size: 14px;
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
            font-size: 14px;
            font-weight: bold;
            color: #172b4d;
        }

        .user-role {
            font-size: 12px;
            color: #718096;
            margin-top: 4px;
        }

        .logout-btn {
            background: #dc2626;
            color: white;
            text-decoration: none;
            padding: 11px 17px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.2s;
            white-space: nowrap;
        }

        .logout-btn:hover {
            background: #b91c1c;
        }

        /* Statistics */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .stat-label {
            color: #718096;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #172b4d;
        }

        .stat-note {
            color: #8a97aa;
            font-size: 12px;
            margin-top: 8px;
        }

        /* Content Cards */

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 22px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            margin-bottom: 22px;
            min-width: 0;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }

        .card-header h2 {
            font-size: 18px;
        }

        .view-link {
            color: #2563eb;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        /* Table */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            color: #8491a5;
            font-size: 12px;
            padding: 12px 10px;
            border-bottom: 1px solid #edf0f5;
        }

        td {
            padding: 15px 10px;
            font-size: 13px;
            border-bottom: 1px solid #f0f2f6;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            background: #e8f0ff;
            color: #2563eb;
        }

        .badge.converted {
            background: #dcfce7;
            color: #15803d;
        }

        .badge.rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* Quick Actions */

        .quick-action {
            display: block;
            padding: 15px;
            border: 1px solid #edf0f5;
            border-radius: 9px;
            text-decoration: none;
            color: #172b4d;
            margin-bottom: 12px;
            transition: 0.2s;
        }

        .quick-action:hover {
            border-color: #2563eb;
            background: #f7faff;
        }

        .quick-action strong {
            display: block;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .quick-action span {
            color: #8491a5;
            font-size: 12px;
        }

        .coming-soon {
            display: inline-block;
            font-size: 10px;
            background: #f1f5f9;
            color: #64748b;
            padding: 4px 7px;
            border-radius: 10px;
            margin-left: 5px;
        }

        .empty {
            text-align: center;
            color: #8491a5;
            padding: 25px;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 12px;
            margin-top: 25px;
        }

        /* Responsive */

        @media (max-width: 1000px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 700px) {

            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .stats {
                grid-template-columns: 1fr 1fr;
            }

            .table-wrapper {
                overflow-x: auto;
            }

        }

    </style>

</head>

<body>

<!-- Sidebar -->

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

        <a href="#">
            ▤ Engagements
            <span class="coming-soon">Soon</span>
        </a>

        <a href="#">
            ♙ Staff Planning
            <span class="coming-soon">Soon</span>
        </a>

        <a href="#">
            ◷ Timesheets
            <span class="coming-soon">Soon</span>
        </a>

        <a href="#">
            ▣ Tax Deadlines
            <span class="coming-soon">Soon</span>
        </a>

    </div>

</div>


<!-- Main Dashboard -->

<div class="main">

    <!-- Topbar -->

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


    <!-- Statistics -->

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
                Available team members
            </div>

        </div>

    </div>


    <!-- Recent Leads and Quick Actions -->

    <div class="content-grid">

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


        <!-- Quick Actions -->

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


    <!-- Footer -->

    <div class="footer">

        AuditFlow © <?php echo date("Y"); ?>
        | Audit & Tax Management System

    </div>

</div>

</body>
</html>