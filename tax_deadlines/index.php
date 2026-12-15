<?php

require_once __DIR__ . '/_bootstrap.php';

refresh_deadline_status();

$sql = "
    SELECT
        d.*,
        c.company_name,
        s.full_name,
        e.engagement_name

    FROM tax_deadlines d

    LEFT JOIN clients c
        ON d.client_id = c.client_id

    LEFT JOIN staff s
        ON d.assigned_staff_id = s.staff_id

    LEFT JOIN engagements e
        ON d.engagement_id = e.engagement_id

    ORDER BY d.due_date ASC
";

$result = $conn->query($sql);

$total = $conn->query("
    SELECT COUNT(*) AS total
    FROM tax_deadlines
")->fetch_assoc()['total'];

$upcoming = $conn->query("
    SELECT COUNT(*) AS total
    FROM tax_deadlines
    WHERE status = 'Upcoming'
")->fetch_assoc()['total'];

$overdue = $conn->query("
    SELECT COUNT(*) AS total
    FROM tax_deadlines
    WHERE status = 'Overdue'
")->fetch_assoc()['total'];

$completed = $conn->query("
    SELECT COUNT(*) AS total
    FROM tax_deadlines
    WHERE status = 'Completed'
")->fetch_assoc()['total'];

page_header('Tax Deadlines');

if (!empty($_SESSION['deadline_message'])):

?>

<div class="notice <?= h($_SESSION['deadline_message_type'] ?? 'success') ?>">

    <?= h($_SESSION['deadline_message']) ?>

</div>

<?php

unset($_SESSION['deadline_message']);
unset($_SESSION['deadline_message_type']);

endif;

?>

<div class="cards">

    <div class="card">
        <div class="metric-label">Total Deadlines</div>
        <div class="metric-value"><?= (int)$total ?></div>
    </div>

    <div class="card">
        <div class="metric-label">Upcoming</div>
        <div class="metric-value"><?= (int)$upcoming ?></div>
    </div>

    <div class="card">
        <div class="metric-label">Overdue</div>
        <div class="metric-value"><?= (int)$overdue ?></div>
    </div>

    <div class="card">
        <div class="metric-label">Completed</div>
        <div class="metric-value"><?= (int)$completed ?></div>
    </div>

</div>

<section class="panel">

    <div class="panel-head">

        <h2>Deadline Register</h2>

        <div class="actions">

            <a href="add_deadline.php" class="btn">
                + Add Deadline
            </a>

            <a href="rules.php" class="btn btn-light">
                CP204 Rules
            </a>

        </div>

    </div>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Client</th>
                    <th>Milestone</th>
                    <th>Engagement</th>
                    <th>Due Date</th>
                    <th>Assigned Staff</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>

                        <td><?= h($row['company_name']) ?></td>

                        <td><?= h($row['milestone_type']) ?></td>

                        <td><?= h($row['engagement_name'] ?? '-') ?></td>

                        <td><?= h($row['due_date']) ?></td>

                        <td><?= h($row['full_name'] ?? 'Unassigned') ?></td>

                        <td>

                            <span class="badge <?= h($row['status']) ?>">
                                <?= h($row['status']) ?>
                            </span>

                        </td>

                        <td>

                            <div class="actions">

                                <a
                                    class="btn btn-small btn-light"
                                    href="edit_deadline.php?id=<?= (int)$row['deadline_id'] ?>"
                                >
                                    Edit
                                </a>

                                <?php if ($row['status'] !== 'Completed'): ?>

                                    <a
                                        class="btn btn-small"
                                        href="complete_deadline.php?id=<?= (int)$row['deadline_id'] ?>"
                                    >
                                        Complete
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty">
                        No deadlines available.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php page_footer(); ?>