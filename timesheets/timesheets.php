<?php

require_once __DIR__ . '/../includes/workforce.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        checkPost();

        $action = $_POST['action'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'create') {
            $eid = (int) ($_POST['engagement_id'] ?? 0);
            $date = $_POST['work_date'] ?? '';
            $hours = numberHours($_POST['hours'] ?? '', 24);
            $desc = trim($_POST['description'] ?? '');

            if (!validDate($date) || $date > date('Y-m-d')) {
                throw new RuntimeException('Invalid work date.');
            }

            $assigned = rows(
                'SELECT engagement_id FROM engagements WHERE engagement_id = ? AND (manager_id = ? OR EXISTS (SELECT 1 FROM engagement_staff WHERE engagement_id = ? AND staff_id = ?))',
                'iiii',
                $eid,
                $staffId,
                $eid,
                $staffId
            );

            if (!$assigned) {
                throw new RuntimeException('You are not assigned to this engagement.');
            }

            query(
                'INSERT INTO timesheets (engagement_id, staff_id, work_date, hours, description) VALUES (?, ?, ?, ?, ?)',
                'iisds',
                $eid,
                $staffId,
                $date,
                $hours,
                $desc
            );

        } elseif ($action === 'submit') {

            $s = query(
                "UPDATE timesheets SET status = 'Submitted', submitted_at = NOW() WHERE timesheet_id = ? AND staff_id = ? AND status = 'Draft'",
                'ii',
                $id,
                $staffId
            );

            if (!$s->affected_rows) {
                throw new RuntimeException('Only your draft can be submitted.');
            }

        } elseif (in_array($action, ['approve', 'reject'], true)) {

            if (!$manager) {
                throw new RuntimeException('Manager access required.');
            }

            $t = rows(
                'SELECT t.staff_id, t.status, e.manager_id FROM timesheets t JOIN engagements e ON e.engagement_id = t.engagement_id WHERE t.timesheet_id = ?',
                'i',
                $id
            )[0] ?? null;

            if (!$t || $t['status'] !== 'Submitted') {
                throw new RuntimeException('Only submitted timesheets can be reviewed.');
            }

            if ((int) $t['staff_id'] === $staffId) {
                throw new RuntimeException('You cannot approve or reject your own timesheet.');
            }

            if ($me['role'] !== 'Partner' && (int) $t['manager_id'] !== $staffId) {
                throw new RuntimeException('Only the assigned manager or a partner can review.');
            }

            $status = $action === 'approve' ? 'Approved' : 'Rejected';

            $s = query(
                "UPDATE timesheets SET status = ?, approved_by = IF(? = 'Approved', ?, NULL), approved_at = IF(? = 'Approved', NOW(), NULL) WHERE timesheet_id = ? AND status = 'Submitted' AND staff_id <> ?",
                'ssisii',
                $status,
                $status,
                $staffId,
                $status,
                $id,
                $staffId
            );

            if (!$s->affected_rows) {
                throw new RuntimeException('Timesheet already reviewed.');
            }

        } else {
            throw new RuntimeException('Invalid action.');
        }

        header('Location: timesheets.php');
        exit;

    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to save timesheet.';
    }
}

$eng = rows(
    'SELECT DISTINCT e.engagement_id, e.engagement_name FROM engagements e LEFT JOIN engagement_staff es ON es.engagement_id = e.engagement_id WHERE es.staff_id = ? OR e.manager_id = ?',
    'ii',
    $staffId,
    $staffId
);

$list = rows(
    'SELECT t.*, e.engagement_name, e.manager_id, e.budgeted_hours, s.full_name FROM timesheets t JOIN engagements e ON e.engagement_id = t.engagement_id JOIN staff s ON s.staff_id = t.staff_id WHERE t.staff_id = ? OR e.manager_id = ? OR ? = 1 ORDER BY t.timesheet_id DESC',
    'iii',
    $staffId,
    $staffId,
    (int) ($me['role'] === 'Partner')
);

$fullName = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'Staff';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timesheets | AuditFlow</title>
    <link rel="stylesheet" href="../assets/style.css?v=3">
</head>

<body class="timesheets-page">

<div class="sidebar">

    <div class="logo">AuditFlow</div>

    <div class="logo-sub">
        Audit &amp; Tax Management System
    </div>

    <div class="menu">

        <div class="menu-title">Main Menu</div>

        <a href="../index.php">
            ▦ Dashboard
        </a>

        <a href="../clients/leads.php">
            ♧ Leads
        </a>

        <a href="../clients/clients.php">
            ▣ Clients
        </a>

        <div class="menu-title">Management</div>

        <a href="../engagements/engagements.php">
            ▤ Engagements
        </a>

        <a href="../staff_planner/planner.php">
            ♙ Staff Planning
        </a>

        <a href="timesheets.php" class="active">
            ◷ Timesheets
        </a>

        <a href="../tax_deadlines/index.php">
            ▣ Tax Deadlines
        </a>

    </div>

</div>

</div>


<div class="main">

    <div class="topbar">

        <div class="timesheets-topbar-heading">
            <h1>Timesheets</h1>
        </div>

        <div class="user-info">

            <div class="timesheets-user-details">
                <strong><?= h($fullName) ?></strong>
                <span><?= h($role) ?></span>
            </div>

            <a href="../authentication/logout.php" class="logout-btn">
                Logout
            </a>

        </div>

    </div>


    <div class="timesheets-content">

        <div class="timesheets-page-header">

            <div class="timesheets-heading">
                <h2>Timesheets &amp; Time Costing</h2>
                <p>Manage working hours and timesheet records.</p>
            </div>

        </div>


        <?php if ($error): ?>

            <div class="timesheets-alert">
                <?= h($error) ?>
            </div>

        <?php endif; ?>


        <!-- CREATE TIMESHEET -->

        <div class="timesheets-card">

            <div class="timesheets-card-header">
                <h3>Create Timesheet</h3>
            </div>

            <form method="post" class="timesheets-form">

                <?php token(); ?>

                <input type="hidden" name="action" value="create">

                <div class="timesheets-form-grid">

                    <div class="timesheets-form-group">

                        <label>Engagement</label>

                        <select name="engagement_id" required>

                            <?php foreach ($eng as $e): ?>

                                <option value="<?= h($e['engagement_id']) ?>">
                                    <?= h($e['engagement_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="timesheets-form-group">

                        <label>Work Date</label>

                        <input
                            type="date"
                            name="work_date"
                            value="<?= date('Y-m-d') ?>"
                            required
                        >

                    </div>


                    <div class="timesheets-form-group">

                        <label>Hours</label>

                        <input
                            type="number"
                            name="hours"
                            min="0.01"
                            max="24"
                            step="0.01"
                            required
                        >

                    </div>


                    <div class="timesheets-form-group">

                        <label>Description</label>

                        <input
                            type="text"
                            name="description"
                        >

                    </div>

                </div>


                <div class="timesheets-form-actions">

                    <button type="submit" class="timesheets-btn timesheets-btn-primary">
                        Save Draft
                    </button>

                </div>

            </form>

        </div>


        <!-- TIMESHEET TABLE -->

        <div class="timesheets-card">

            <div class="timesheets-card-header">
                <h3>Timesheet Records</h3>
                <span class="timesheets-record-label">
                    <?= count($list) ?> Records
                </span>
            </div>


            <div class="timesheets-table-wrapper">

                <table class="timesheets-table">

                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Engagement</th>
                            <th>Date</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th>Budget / Actual / Variance</th>
                            <th>Action</th>
                        </tr>
                    </thead>


                    <tbody>

                        <?php foreach ($list as $t): ?>

                            <?php
                            $actual = engagementActualHours(
                                $conn,
                                (int) $t['engagement_id']
                            );

                            $variance = $actual - $t['budgeted_hours'];
                            ?>

                            <tr>

                                <td><?= h($t['full_name']) ?></td>

                                <td><?= h($t['engagement_name']) ?></td>

                                <td><?= h($t['work_date']) ?></td>

                                <td><?= h($t['hours']) ?></td>

                                <td>

                                    <span class="timesheets-status
                                        <?php
                                        if ($t['status'] === 'Approved') {
                                            echo 'status-approved';
                                        } elseif ($t['status'] === 'Rejected') {
                                            echo 'status-rejected';
                                        } elseif ($t['status'] === 'Submitted') {
                                            echo 'status-submitted';
                                        } else {
                                            echo 'status-draft';
                                        }
                                        ?>">
                                        <?= h($t['status']) ?>
                                    </span>

                                </td>


                                <td>

                                    <?= h($t['budgeted_hours'] . ' / ' . $actual . ' / ' . $variance) ?>

                                    <?php if ($variance > 0): ?>

                                        <span class="timesheets-warning">
                                            Over budget
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <div class="timesheets-actions">

                                        <?php if (
                                            $t['status'] === 'Draft'
                                            && (int) $t['staff_id'] === $staffId
                                        ): ?>

                                            <form method="post">

                                                <?php token(); ?>

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= h($t['timesheet_id']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="action"
                                                    value="submit"
                                                    class="timesheets-btn timesheets-btn-submit"
                                                >
                                                    Submit
                                                </button>

                                            </form>


                                        <?php elseif (
                                            $t['status'] === 'Submitted'
                                            && $manager
                                            && (
                                                $me['role'] === 'Partner'
                                                || (int) $t['manager_id'] === $staffId
                                            )
                                        ): ?>

                                            <?php if ((int) $t['staff_id'] === $staffId): ?>

                                                Self-approval prohibited

                                            <?php else: ?>

                                                <form method="post" class="timesheets-review-form">

                                                    <?php token(); ?>

                                                    <input
                                                        type="hidden"
                                                        name="id"
                                                        value="<?= h($t['timesheet_id']) ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="action"
                                                        value="approve"
                                                        class="timesheets-btn timesheets-btn-approve"
                                                    >
                                                        Approve
                                                    </button>

                                                    <button
                                                        type="submit"
                                                        name="action"
                                                        value="reject"
                                                        class="timesheets-btn timesheets-btn-reject"
                                                    >
                                                        Reject
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (empty($list)): ?>

                            <tr>
                                <td colspan="7" class="timesheets-empty">
                                    No timesheet records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


        <div class="timesheets-copyright">
            © <?= date('Y') ?> AuditFlow. All rights reserved.
        </div>

    </div>

</div>

</body>
</html>