<?php

require_once __DIR__ . '/_bootstrap.php';

refresh_deadline_status();

/*
|--------------------------------------------------------------------------
| Get Deadline Records
|--------------------------------------------------------------------------
*/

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

/*
|--------------------------------------------------------------------------
| Get Summary Statistics
|--------------------------------------------------------------------------
*/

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

/*
|--------------------------------------------------------------------------
| Page Header
|--------------------------------------------------------------------------
*/

page_header('Tax Deadlines');

?>

<!-- ==================================================
     PAGE HEADER
================================================== -->

<div class="leads-page-header">

    <div class="leads-header-left">

        <div class="leads-heading">

            <h2>Tax Deadline Management</h2>

            <p>
                Monitor tax milestones, due dates and completion status.
            </p>

        </div>

    </div>

    <div class="leads-header-right">

        <div class="leads-navigation-buttons">

            <a href="rules.php" class="btn btn-secondary">
                CP204 Rules
            </a>

            <a href="add_deadline.php" class="btn btn-primary">
                + Add Deadline
            </a>

        </div>

    </div>

</div>


<!-- ==================================================
     SESSION NOTIFICATION
================================================== -->

<?php if (!empty($_SESSION['deadline_message'])): ?>

    <div class="deadline-notice <?= h($_SESSION['deadline_message_type'] ?? 'success') ?>">

        <?= h($_SESSION['deadline_message']) ?>

    </div>

    <?php

    unset($_SESSION['deadline_message']);
    unset($_SESSION['deadline_message_type']);

    ?>

<?php endif; ?>


<!-- ==================================================
     SUMMARY CARDS
================================================== -->

<div class="deadline-summary-grid">

    <!-- TOTAL DEADLINES -->

    <div class="deadline-summary-card deadline-summary-total">

        <div class="deadline-summary-top">

            <div class="deadline-summary-icon">
                ▤
            </div>

            <span class="deadline-summary-label">
                Total Deadlines
            </span>

        </div>

        <div class="deadline-summary-value">
            <?= (int)$total ?>
        </div>

        <div class="deadline-summary-description">
            All registered tax deadlines
        </div>

    </div>


    <!-- UPCOMING -->

    <div class="deadline-summary-card deadline-summary-upcoming">

        <div class="deadline-summary-top">

            <div class="deadline-summary-icon">
                ◷
            </div>

            <span class="deadline-summary-label">
                Upcoming
            </span>

        </div>

        <div class="deadline-summary-value">
            <?= (int)$upcoming ?>
        </div>

        <div class="deadline-summary-description">
            Deadlines scheduled ahead
        </div>

    </div>


    <!-- OVERDUE -->

    <div class="deadline-summary-card deadline-summary-overdue">

        <div class="deadline-summary-top">

            <div class="deadline-summary-icon">
                !
            </div>

            <span class="deadline-summary-label">
                Overdue
            </span>

        </div>

        <div class="deadline-summary-value">
            <?= (int)$overdue ?>
        </div>

        <div class="deadline-summary-description">
            Deadlines requiring attention
        </div>

    </div>


    <!-- COMPLETED -->

    <div class="deadline-summary-card deadline-summary-completed">

        <div class="deadline-summary-top">

            <div class="deadline-summary-icon">
                ✓
            </div>

            <span class="deadline-summary-label">
                Completed
            </span>

        </div>

        <div class="deadline-summary-value">
            <?= (int)$completed ?>
        </div>

        <div class="deadline-summary-description">
            Successfully completed deadlines
        </div>

    </div>

</div>


<!-- ==================================================
     DEADLINE REGISTER
================================================== -->

<section class="leads-card deadline-register-card">

    <div class="leads-card-header">

        <div>

            <h2>Deadline Register</h2>

            <p>
                View and manage all recorded tax deadlines.
            </p>

        </div>

        <div class="leads-record-label">

            <?= (int)$total ?> Records

        </div>

    </div>


    <!-- DEADLINE TABLE -->

    <div class="leads-table-wrapper">

        <table class="leads-table deadline-table">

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

                        <!-- CLIENT -->

                        <td>
                            <span class="deadline-client-name">
                                <?= h($row['company_name'] ?? 'Unknown Client') ?>
                            </span>
                        </td>


                        <!-- MILESTONE -->

                        <td>
                            <?= h($row['milestone_type']) ?>
                        </td>


                        <!-- ENGAGEMENT -->

                        <td>
                            <?= h($row['engagement_name'] ?? '-') ?>
                        </td>


                        <!-- DUE DATE -->

                        <td>
                            <span class="deadline-date">
                                <?= h($row['due_date']) ?>
                            </span>
                        </td>


                        <!-- ASSIGNED STAFF -->

                        <td>
                            <?= h($row['full_name'] ?? 'Unassigned') ?>
                        </td>


                        <!-- STATUS -->

                        <td>

                            <?php

                            $statusClass = strtolower(
                                preg_replace('/[^a-zA-Z0-9]+/', '-', $row['status'])
                            );

                            ?>

                            <span class="deadline-status-badge <?= h($statusClass) ?>">

                                <?= h($row['status']) ?>

                            </span>

                        </td>


                        <!-- ACTIONS -->

                        <td>

                            <div class="leads-actions">

                                <a
                                    href="edit_deadline.php?id=<?= (int)$row['deadline_id'] ?>"
                                    class="btn btn-small btn-secondary"
                                >
                                    Edit
                                </a>


                                <?php if ($row['status'] !== 'Completed'): ?>

                                    <a
                                        href="complete_deadline.php?id=<?= (int)$row['deadline_id'] ?>"
                                        class="btn btn-small btn-primary"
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

                    <td colspan="7">

                        <div class="deadline-empty">

                            <div class="deadline-empty-icon">
                                ▤
                            </div>

                            <h3>No Deadlines Found</h3>

                            <p>
                                There are currently no registered tax deadlines.
                            </p>

                            <a href="add_deadline.php" class="btn btn-primary">
                                + Add First Deadline
                            </a>

                        </div>

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<?php page_footer(); ?>