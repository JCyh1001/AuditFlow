<?php
require_once "../authentication/auth.php";
requireRole(["Partner", "Manager"]);
require_once "../config/database.php";

// Get all leads
$result = $conn->query(
    "SELECT * FROM leads ORDER BY lead_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Leads | AuditFlow</title>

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

.btn-secondary:hover {
    background: #dfe6ef;
}

.btn-edit {
    background: #e8f0ff;
    color: #2563eb;
}

.btn-convert {
    background: #e6f7ee;
    color: #16834a;
}

/* Card */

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
    margin-bottom: 20px;
}

.card-header h2 {
    font-size: 18px;
    color: #172b4d;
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

/* Status */

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-New {
    background: #e8f0ff;
    color: #2563eb;
}

.status-Contacted {
    background: #fff4df;
    color: #b7791f;
}

.status-Interested {
    background: #e6f7ee;
    color: #16834a;
}

.status-Converted {
    background: #dcfce7;
    color: #15803d;
}

.status-Rejected {
    background: #fee2e2;
    color: #dc2626;
}

/* Actions */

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
}

</style>
</head>

<body>

<div class="page">

    <!-- Header -->

    <div class="header">

        <div>
            <h1>Leads Management</h1>
            <p>Dashboard / Leads</p>
        </div>

        <a href="add_lead.php" class="btn btn-primary">
            + Add New Lead
        </a>

    </div>

    <!-- Leads Table -->

    <div class="card">

        <div class="card-header">
            <h2>All Leads</h2>
        </div>

        <div class="table-wrapper">

            <table>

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

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row["lead_id"]); ?>
                        </td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($row["company_name"]); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["contact_person"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["email"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["phone"] ?? ""); ?>
                        </td>

                        <td>

                            <?php
                            $status = $row["status"];
                            $statusClass = "status-" . str_replace(" ", "-", $status);
                            ?>

                            <span class="status <?php echo htmlspecialchars($statusClass); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>

                        </td>

                        <td>

                            <div class="actions">

                                <a
                                    href="edit_lead.php?id=<?php echo $row['lead_id']; ?>"
                                    class="btn btn-edit">
                                    Edit
                                </a>

                                <?php if ($row["status"] !== "Converted"): ?>

                                    <a
                                        href="convert_client.php?id=<?php echo $row['lead_id']; ?>"
                                        class="btn btn-convert">
                                        Convert
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No leads found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- Footer Navigation -->

    <div class="footer">

        <a href="../index.php" class="btn btn-secondary">
            ← Dashboard
        </a>

        <a href="clients.php" class="btn btn-secondary">
            View Clients
        </a>

    </div>

</div>

</body>
</html>