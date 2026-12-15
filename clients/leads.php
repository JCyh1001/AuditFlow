<?php

require_once __DIR__ . "/../authentication/auth.php";
requireRole(["Partner", "Manager"]);

require_once __DIR__ . "/../config/database.php";

// Get all leads
$result = $conn->query(
    "SELECT * FROM leads ORDER BY lead_id DESC"
);

// User Information
$fullName = $_SESSION["full_name"] ?? "User";
$role = $_SESSION["role"] ?? "Staff";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Leads | AuditFlow</title>

    <link rel="stylesheet" href="../assets/style.css?v=3">

</head>

<body class="leads-page">

<!-- ==================================================
     SIDEBAR
================================================== -->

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

        <a href="leads.php" class="active">
            ♧ Leads
        </a>

        <a href="clients.php">
            ▣ Clients
        </a>

        <div class="menu-title">
            Management
        </div>

        <a href="../engagements/edit_engagement.php">
            ▤ Engagements
        </a>

        <a href="../staff_planner/planner.php">
            ♙ Staff Planning
        </a>

        <a href="../timesheets/timesheets.php">
            ◷ Timesheets
        </a>

        <a href="../tax_deadlines/index.php">
            ▣ Tax Deadlines
            <span class="coming-soon">Soon</span>
        </a>

    </div>

</div>


<!-- ==================================================
     MAIN CONTENT
================================================== -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div class="leads-topbar-heading">

            <h1>Leads Management</h1>

            <p>
                Dashboard / Leads
            </p>

        </div>

        <div class="user-info">

            <div class="leads-user-details">

                <strong>
                    <?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>
                </strong>

                <small>
                    <?= htmlspecialchars($role, ENT_QUOTES, "UTF-8") ?>
                </small>

            </div>

            <a
                href="../authentication/logout.php"
                class="logout-btn"
                onclick="return confirm('Are you sure you want to logout?');"
            >
                Logout
            </a>

        </div>

    </div>


    <!-- ==================================================
         PAGE HEADER
    ================================================== -->

    <div class="leads-page-header">

        <!-- LEFT SIDE -->

        <div class="leads-header-left">

            <div class="leads-heading">

                <h2>
                    Leads Overview
                </h2>

                <p>
                    Manage and track your potential clients.
                </p>

            </div>


            <!-- NAVIGATION BUTTONS -->

            <div class="leads-navigation-buttons">

                <a href="../index.php" class="leads-btn leads-btn-secondary">

                    ← Dashboard

                </a>

                <a href="clients.php" class="leads-btn leads-btn-secondary">

                    View Clients →

                </a>

            </div>

        </div>


        <!-- RIGHT SIDE -->

        <div class="leads-header-right">

            <a href="add_lead.php" class="leads-btn leads-btn-primary">

                <span>+</span>

                Add New Lead

            </a>

        </div>

    </div>


    <!-- ==================================================
         LEADS CARD
    ================================================== -->

    <div class="leads-card">

        <div class="leads-card-header">

            <div>

                <h3>
                    All Leads
                </h3>

                <p>
                    View and manage your registered potential clients.
                </p>

            </div>

            <span class="leads-record-label">
                Lead Records
            </span>

        </div>


        <!-- TABLE -->

        <div class="leads-table-wrapper">

            <table class="leads-table">

                <thead>

                    <tr>

                        <th>Lead ID</th>

                        <th>Company Name</th>

                        <th>Contact Person</th>

                        <th>Email</th>

                        <th>Phone</th>

                        <th>Status</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                    <?php

                    $status = $row["status"] ?? "";

                    $statusClass = "status-" . str_replace(
                        " ",
                        "-",
                        $status
                    );

                    ?>

                    <tr>

                        <!-- LEAD ID -->

                        <td>

                            <span class="leads-id">

                                #<?= htmlspecialchars(
                                    $row["lead_id"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>

                        </td>


                        <!-- COMPANY NAME -->

                        <td>

                            <strong class="leads-company-name">

                                <?= htmlspecialchars(
                                    $row["company_name"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </strong>

                        </td>


                        <!-- CONTACT PERSON -->

                        <td>

                            <?= htmlspecialchars(
                                $row["contact_person"] ?? "",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </td>


                        <!-- EMAIL -->

                        <td>

                            <?php if (!empty($row["email"])): ?>

                                <a
                                    href="mailto:<?= htmlspecialchars(
                                        $row["email"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    class="leads-email"
                                >

                                    <?= htmlspecialchars(
                                        $row["email"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </a>

                            <?php else: ?>

                                <span class="leads-muted">-</span>

                            <?php endif; ?>

                        </td>


                        <!-- PHONE -->

                        <td>

                            <?= htmlspecialchars(
                                $row["phone"] ?? "",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <span class="status <?= htmlspecialchars(
                                $statusClass,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>">

                                <?= htmlspecialchars(
                                    $status,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>

                        </td>


                        <!-- ACTIONS -->

                        <td>

                            <div class="leads-actions">

                                <a
                                    href="edit_lead.php?id=<?= (int)$row['lead_id'] ?>"
                                    class="leads-btn leads-btn-edit"
                                >
                                    Edit
                                </a>


                                <?php if ($status !== "Converted"): ?>

                                    <a
                                        href="convert_client.php?id=<?= (int)$row['lead_id'] ?>"
                                        class="leads-btn leads-btn-convert"
                                    >
                                        Convert
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                    <?php endwhile; ?>


                <?php else: ?>

                    <tr>

                        <td colspan="7" class="leads-empty">

                            <div class="leads-empty-content">

                                <h3>
                                    No Leads Found
                                </h3>

                                <p>
                                    There are currently no lead records available.
                                </p>

                                <a
                                    href="add_lead.php"
                                    class="leads-btn leads-btn-primary"
                                >
                                    + Add New Lead
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- COPYRIGHT -->

    <div class="leads-copyright">

        © <?= date("Y") ?> AuditFlow. All rights reserved.

    </div>

</div>

</body>
</html>