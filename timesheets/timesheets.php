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
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to save timesheet.';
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

page('Timesheets & Time Costing', 'timesheets', 'Engagement hours, approvals and budget variance');
notice($error);
?>

<form method="post">
    <?php token(); ?>
    <input type="hidden" name="action" value="create">

    <label>
        Engagement
        <select name="engagement_id" required>
            <?php foreach ($eng as $e): ?>
                <option value="<?= h($e['engagement_id']) ?>">
                    <?= h($e['engagement_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Work date
        <input type="date" name="work_date" value="<?= date('Y-m-d') ?>" required>
    </label>

    <label>
        Hours
        <input type="number" name="hours" min="0.01" max="24" step="0.01" required>
    </label>

    <label>
        Description
        <input type="text" name="description">
    </label>

    <button type="submit">Save draft</button>
</form>

<div class="card scroll">
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Engagement</th>
                <th>Date</th>
                <th>Hours</th>
                <th>Status</th>
                <th>Budget / actual / variance</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($list as $t): ?>
                <?php
                $actual = engagementActualHours($conn, (int) $t['engagement_id']);
                $variance = $actual - $t['budgeted_hours'];
                ?>
                <tr>
                    <td><?= h($t['full_name']) ?></td>
                    <td><?= h($t['engagement_name']) ?></td>
                    <td><?= h($t['work_date']) ?></td>
                    <td><?= h($t['hours']) ?></td>
                    <td><?= h($t['status']) ?></td>
                    <td>
                        <?= h($t['budgeted_hours'] . ' / ' . $actual . ' / ' . $variance) ?>
                        <?php if ($variance > 0): ?>
                            <span class="warning">Over budget</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['status'] === 'Draft' && (int) $t['staff_id'] === $staffId): ?>
                            <form method="post">
                                <?php token(); ?>
                                <input type="hidden" name="id" value="<?= h($t['timesheet_id']) ?>">
                                <button type="submit" name="action" value="submit">Submit</button>
                            </form>
                        <?php elseif ($t['status'] === 'Submitted' && $manager && ($me['role'] === 'Partner' || (int) $t['manager_id'] === $staffId)): ?>
                            <?php if ((int) $t['staff_id'] === $staffId): ?>
                                Self-approval prohibited
                            <?php else: ?>
                                <form method="post">
                                    <?php token(); ?>
                                    <input type="hidden" name="id" value="<?= h($t['timesheet_id']) ?>">
                                    <button type="submit" name="action" value="approve">Approve</button>
                                    <button type="submit" name="action" value="reject">Reject</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

        </div>
    </main>
</body>
</html>