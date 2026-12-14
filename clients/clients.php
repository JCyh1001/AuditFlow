<?php
require_once "../authentication/auth.php";
requireRole(["Partner", "Manager"]);
require_once "../config/database.php";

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

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263445;
}

.page {
    max-width: 1200px;
    margin: 40px auto;
    padding: 20px;
}

/* Header */

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    font-size: 28px;
    color: #172b4d;
    margin-bottom: 8px;
}

.header p {
    color: #718096;
    font-size: 14px;
}

/* Buttons */

.btn {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1d4ed8;
}

.btn-secondary {
    background: #edf1f7;
    color: #40516a;
}

.btn-view {
    background: #e8f0ff;
    color: #2563eb;
}

.btn-edit {
    background: #fff4df;
    color: #b7791f;
}

/* Statistics */

.stats-card {
    background: white;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    margin-bottom: 25px;
    max-width: 260px;
}

.stats-label {
    color: #718096;
    font-size: 13px;
    margin-bottom: 10px;
}

.stats-number {
    font-size: 30px;
    font-weight: bold;
    color: #172b4d;
}

/* Main card */

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.card-header h2 {
    font-size: 18px;
    color: #172b4d;
}

/* Search */

.search-form {
    display: flex;
    gap: 8px;
}

.search-form input {
    padding: 10px 13px;
    border: 1px solid #dce3ec;
    border-radius: 7px;
    outline: none;
    min-width: 230px;
}

.search-form input:focus {
    border-color: #3578e5;
}

/* Table */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

thead {
    background: #f5f7fb;
}

th {
    padding: 15px;
    text-align: left;
    font-size: 13px;
    color: #64748b;
}

td {
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
    font-size: 14px;
}

tbody tr:hover {
    background: #f9fbff;
}

.company-name {
    font-weight: 600;
    color: #172b4d;
}

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #718096;
}

/* Footer */

.footer {
    margin-top: 20px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* Responsive */

@media (max-width: 600px) {

    .page {
        margin: 15px auto;
    }

    .card {
        padding: 15px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .search-form {
        width: 100%;
        flex-direction: column;
    }

    .search-form input {
        width: 100%;
    }

    .stats-card {
        max-width: 100%;
    }
}

</style>
</head>

<body>

<div class="page">

    <!-- Header -->

    <div class="header">

        <div>
            <h1>Clients Management</h1>
            <p>Dashboard / Clients</p>
        </div>

    </div>

    <!-- Statistics -->

    <div class="stats-card">

        <div class="stats-label">
            Total Clients
        </div>

        <div class="stats-number">
            <?php echo htmlspecialchars($totalClients); ?>
        </div>

    </div>

    <!-- Client Table -->

    <div class="card">

        <div class="card-header">

            <h2>All Clients</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search company or registration no."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                <?php if ($search !== ""): ?>

                    <a href="clients.php" class="btn btn-secondary">
                        Reset
                    </a>

                <?php endif; ?>

            </form>

        </div>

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
                            <?php echo htmlspecialchars($row["client_id"]); ?>
                        </td>

                        <td class="company-name">
                            <?php echo htmlspecialchars($row["company_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["registration_no"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["email"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["phone"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["created_at"] ?? ""); ?>
                        </td>

                        <td>

                            <div class="actions">

                                <a
                                    href="view_client.php?id=<?php echo $row['client_id']; ?>"
                                    class="btn btn-view">
                                    View
                                </a>

                                <a
                                    href="edit_client.php?id=<?php echo $row['client_id']; ?>"
                                    class="btn btn-edit">
                                    Edit
                                </a>

                            </div>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No clients found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- Footer -->

    <div class="footer">

        <a href="../index.php" class="btn btn-secondary">
            ← Dashboard
        </a>

        <a href="leads.php" class="btn btn-secondary">
            View Leads
        </a>

    </div>

</div>

</body>
</html>