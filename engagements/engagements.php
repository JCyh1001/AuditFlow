<?php

declare(strict_types=1);

require_once __DIR__ . '/../authentication/auth.php';
requireRole(['Manager', 'Partner']);
require_once __DIR__ . '/../config/database.php';

function h(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$sql = "
    SELECT 
        e.*, 
        c.company_name, 
        m.full_name AS manager_name, 
        (
            SELECT GROUP_CONCAT(s.full_name ORDER BY s.full_name SEPARATOR ', ') 
            FROM engagement_staff es 
            JOIN staff s ON s.staff_id = es.staff_id 
            WHERE es.engagement_id = e.engagement_id
        ) AS assigned_staff, 
        COALESCE(
            (
                SELECT SUM(t.hours) 
                FROM timesheets t 
                WHERE t.engagement_id = e.engagement_id 
                  AND t.status = 'Approved'
            ), 
            0
        ) AS actual_hours 
    FROM engagements e 
    JOIN clients c ON c.client_id = e.client_id 
    LEFT JOIN staff m ON m.staff_id = e.manager_id 
    ORDER BY e.engagement_id DESC
";

$rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$today = date('Y-m-d');
$overdue = 0;
$overbudget = 0;
$progress = 0;

foreach ($rows as $r) {
    $isOverdue = !empty($r['end_date']) && $r['end_date'] < $today && $r['status'] !== 'Completed';
    $isOverbudget = (float) $r['actual_hours'] > (float) $r['budgeted_hours'];

    $overdue += (int) $isOverdue;
    $overbudget += (int) $isOverbudget;
    $progress += (int) ($r['status'] === 'In Progress');
}

$stats = [
    'Total Engagements' => count($rows),
    'In Progress'       => $progress,
    'Overdue'           => $overdue,
    'Over Budget'       => $overbudget,
];

$basePath = '../';
$activePage = 'engagements';
$pageTitle = 'Engagement Management';
$pageSubtitle = 'Manage audit and tax engagements, staff assignments and budgets.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Engagements | AuditFlow</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/header.php'; ?>

    <div class="stats">
        <?php foreach ($stats as $label => $number): ?>
            <div class="stat-card">
                <div class="stat-label"><?= h($label) ?></div>
                <div class="stat-number"><?= h($number) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Engagement Records</h2>
            <a class="btn" href="edit_engagement.php">+ Create Engagement</a>
        </div>

        <div class="table-wrapper" style="overflow-x: auto;">
            <table style="min-width: 1100px;">
                <thead>
                    <tr>
                        <th>Engagement</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Manager</th>
                        <th>Assigned Staff</th>
                        <th>Start Date</th>
                        <th>Deadline</th>
                        <th>Budget (h)</th>
                        <th>Actual (h)</th>
                        <th>Remaining (h)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="12" class="empty">No engagements found.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r): ?>
                        <?php
                        $budgeted = (float) $r['budgeted_hours'];
                        $actual = (float) $r['actual_hours'];
                        $remaining = $budgeted - $actual;
                        $isRowOverdue = !empty($r['end_date']) && $r['end_date'] < $today && $r['status'] !== 'Completed';
                        $isRowOverbudget = $actual > $budgeted;
                        ?>
                        <tr>
                            <td><?= h($r['engagement_name']) ?></td>
                            <td><?= h($r['company_name']) ?></td>
                            <td><?= h($r['engagement_type']) ?></td>
                            <td><?= h($r['manager_name'] ?? 'Unassigned') ?></td>
                            <td><?= h($r['assigned_staff'] ?? 'Unassigned') ?></td>
                            <td><?= h($r['start_date']) ?></td>
                            <td><?= h($r['end_date']) ?></td>
                            <td><?= number_format($budgeted, 2) ?></td>
                            <td><?= number_format($actual, 2) ?></td>
                            <td><?= number_format($remaining, 2) ?></td>
                            <td>
                                <span class="badge"><?= h($r['status']) ?></span>
                                <?php if ($isRowOverdue): ?>
                                    <span class="badge danger">Overdue</span>
                                <?php endif; ?>
                                <?php if ($isRowOverbudget): ?>
                                    <span class="badge danger">Over Budget</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="view-link" href="edit_engagement.php?id=<?= (int) $r['engagement_id'] ?>">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
