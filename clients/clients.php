<?php

require_once "../authentication/auth.php";
requireRole(["Partner", "Manager"]);
require_once "../config/database.php";

// Logged-in User
$fullName = $_SESSION["full_name"] ?? "User";
$role = $_SESSION["role"] ?? "Staff";

// Secure Output
function clientEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Search function
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $keyword = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT * FROM clients
         WHERE company_name LIKE ?
         OR registration_no LIKE ?
         ORDER BY client_id DESC"
    );

    $stmt->bind_param("ss", $keyword, $keyword);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM clients ORDER BY client_id DESC"
    );
}

// Total clients
$countResult = $conn->query(
    "SELECT COUNT(*) AS total FROM clients"
);

$totalClients = $countResult->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Clients | AuditFlow</title>

    <link rel="stylesheet" href="../assets/style.css">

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

        <a href="../index.php">
            ▦ Dashboard
        </a>

        <a href="leads.php">
            ♧ Leads
        </a>

        <a href="clients.php" class="active">
            ▣ Clients
        </a>

        <div class="menu-title">Management</div>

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
        </a>

    </div>

</div>


<!-- =========================
     MAIN CONTENT
========================= -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <h1>Clients Management</h1>

            <p class="subtitle">
                Manage and view all registered clients.
            </p>

        </div>

        <div class="user-info">

            <div class="user-details">

                <div class="user-name">
                    <?= clientEscape($fullName) ?>
                </div>

                <div class="user-role">
                    <?= clientEscape($role) ?>
                </div>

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


    <!-- =========================
         PAGE ACTIONS
    ========================= -->

    <div class="clients-page-actions">

        <div class="clients-breadcrumb">
            Dashboard / Clients
        </div>

        <div class="clients-action-buttons">

            <a href="../index.php" class="clients-btn clients-btn-secondary">
                ← Dashboard
            </a>

            <a href="leads.php" class="clients-btn clients-btn-secondary">
                View Leads →
            </a>

        </div>

    </div>


    <!-- =========================
         STATISTICS
    ========================= -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-label">
                Total Clients
            </div>

            <div class="stat-number">
                <?= clientEscape($totalClients) ?>
            </div>

            <div class="stat-note">
                Registered clients
            </div>

        </div>

    </div>


    <!-- =========================
         CLIENT TABLE
    ========================= -->

    <div class="card">

        <div class="card-header">

            <div>

                <h2>All Clients</h2>

                <p class="clients-table-description">
                    View and manage registered client information.
                </p>

            </div>

        </div>


        <!-- SEARCH -->

        <form method="GET" class="clients-search-form">

            <input
                type="text"
                name="search"
                placeholder="Search company or registration no."
                value="<?= clientEscape($search) ?>"
            >

            <button type="submit" class="clients-btn clients-btn-primary">
                Search
            </button>

            <?php if ($search !== ""): ?>

                <a href="clients.php" class="clients-btn clients-btn-secondary">
                    Reset
                </a>

            <?php endif; ?>

        </form>


        <!-- TABLE -->

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Client ID</th>
                        <th>Company Name</th>
                        <th>Registration No.</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>

                </thead>


                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= clientEscape($row["client_id"]) ?>
                            </td>

                            <td class="clients-company-name">
                                <?= clientEscape($row["company_name"]) ?>
                            </td>

                            <td>
                                <?= clientEscape($row["registration_no"] ?? "") ?>
                            </td>

                            <td>
                                <?= clientEscape($row["email"] ?? "") ?>
                            </td>

                            <td>
                                <?= clientEscape($row["phone"] ?? "") ?>
                            </td>

                            <td>
                                <?= clientEscape($row["created_at"] ?? "") ?>
                            </td>

                            <td>

                                <div class="clients-row-actions">

                                    <a
                                        href="view_client.php?id=<?= urlencode($row['client_id']) ?>"
                                        class="clients-btn clients-btn-view"
                                    >
                                        View
                                    </a>

                                    <a
                                        href="edit_client.php?id=<?= urlencode($row['client_id']) ?>"
                                        class="clients-btn clients-btn-edit"
                                    >
                                        Edit
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="empty">

                            <?php if ($search !== ""): ?>

                                No clients found matching
                                "<?= clientEscape($search) ?>".

                            <?php else: ?>

                                No clients available yet.

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- FOOTER -->

    <div class="footer">

        AuditFlow © <?= date("Y") ?>

        | Audit & Tax Management System

    </div>

</div>

</body>
</html>