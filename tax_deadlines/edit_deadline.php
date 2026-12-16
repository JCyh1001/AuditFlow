<?php

require_once __DIR__ . '/_bootstrap.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT *
    FROM tax_deadlines
    WHERE deadline_id = ?
");

$stmt->bind_param('i', $id);
$stmt->execute();

$d = $stmt->get_result()->fetch_assoc();

if (!$d) {
    redirect_with('Deadline not found.', 'error');
}

$clients = $conn->query("
    SELECT client_id, company_name
    FROM clients
    ORDER BY company_name
");

$staff = $conn->query("
    SELECT staff_id, full_name
    FROM staff
    ORDER BY full_name
");

$engagements = $conn->query("
    SELECT engagement_id, engagement_name
    FROM engagements
    ORDER BY engagement_name
");

$error = '';

$client = (int)$d['client_id'];
$eng = (int)($d['engagement_id'] ?? 0);
$staffId = (int)($d['assigned_staff_id'] ?? 0);
$milestone = $d['milestone_type'];
$due = $d['due_date'];
$comm = $d['commencement_date'] ?? '';
$status = $d['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $client = (int)($_POST['client_id'] ?? 0);

    $eng = (int)($_POST['engagement_id'] ?? 0);

    $staffId = (int)($_POST['assigned_staff_id'] ?? 0);

    $milestone = trim($_POST['milestone_type'] ?? '');

    $due = $_POST['due_date'] ?? '';

    $comm = $_POST['commencement_date'] ?? '';

    $statusInput = $_POST['status'] ?? '';

    if (
        $client < 1 ||
        $milestone === '' ||
        !valid_date($due) ||
        ($comm !== '' && !valid_date($comm))
    ) {

        $error = 'Invalid information.';

    } else {

        $status = $statusInput === 'Completed'
            ? 'Completed'
            : ($due < date('Y-m-d') ? 'Overdue' : 'Upcoming');

        $q = $conn->prepare("
            UPDATE tax_deadlines

            SET
                client_id = ?,
                engagement_id = NULLIF(?,0),
                milestone_type = ?,
                due_date = ?,
                assigned_staff_id = NULLIF(?,0),
                commencement_date = NULLIF(?, ''),
                status = ?

            WHERE deadline_id = ?
        ");

        $q->bind_param(
            'iississi',
            $client,
            $eng,
            $milestone,
            $due,
            $staffId,
            $comm,
            $status,
            $id
        );

        if ($q->execute()) {

            redirect_with('Deadline updated successfully.');

        } else {

            $error = $q->error;

        }
    }
}

page_header('Edit Deadline');

?>

<section class="panel deadline-form-panel">

    <div class="deadline-form-header">

        <div>
            <h2>Edit Deadline</h2>

            <p>
                Update the deadline information, assignment and current status.
            </p>
        </div>

    </div>

    <div class="deadline-summary">

        <div class="deadline-summary-item">
            <span>Deadline ID</span>
            <strong>#<?= (int)$id ?></strong>
        </div>

        <div class="deadline-summary-item">
            <span>Original Due Date</span>
            <strong><?= h($d['due_date']) ?></strong>
        </div>

        <div class="deadline-summary-item">
            <span>Current Status</span>
            <strong><?= h($d['status']) ?></strong>
        </div>

    </div>

    <?php if ($error): ?>

        <div class="notice error">
            <?= h($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST" class="form-grid">

        <div class="field">

            <label>Client <span class="required">*</span></label>

            <select name="client_id" required>

                <option value="">Select Client</option>

                <?php while ($c = $clients->fetch_assoc()): ?>

                    <option
                        value="<?= (int)$c['client_id'] ?>"
                        <?= $client === (int)$c['client_id'] ? 'selected' : '' ?>
                    >
                        <?= h($c['company_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="field">

            <label>Engagement</label>

            <select name="engagement_id">

                <option value="0">None</option>

                <?php while ($e = $engagements->fetch_assoc()): ?>

                    <option
                        value="<?= (int)$e['engagement_id'] ?>"
                        <?= $eng === (int)$e['engagement_id'] ? 'selected' : '' ?>
                    >
                        <?= h($e['engagement_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="field">

            <label>Milestone <span class="required">*</span></label>

            <input
                type="text"
                name="milestone_type"
                maxlength="100"
                value="<?= h($milestone) ?>"
                placeholder="Enter milestone name"
                required
            >

        </div>

        <div class="field">

            <label>Due Date <span class="required">*</span></label>

            <input
                type="date"
                name="due_date"
                value="<?= h($due) ?>"
                required
            >

        </div>

        <div class="field">

            <label>Assigned Staff</label>

            <select name="assigned_staff_id">

                <option value="0">Unassigned</option>

                <?php while ($s = $staff->fetch_assoc()): ?>

                    <option
                        value="<?= (int)$s['staff_id'] ?>"
                        <?= $staffId === (int)$s['staff_id'] ? 'selected' : '' ?>
                    >
                        <?= h($s['full_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="field">

            <label>Commencement Date</label>

            <input
                type="date"
                name="commencement_date"
                value="<?= h($comm) ?>"
            >

        </div>

        <div class="field">

            <label>Status</label>

            <select name="status">

                <?php foreach (['Upcoming', 'Overdue', 'Completed'] as $statusOption): ?>

                    <option
                        value="<?= h($statusOption) ?>"
                        <?= $status === $statusOption ? 'selected' : '' ?>
                    >
                        <?= h($statusOption) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="field full actions">

            <button type="submit" class="btn">
                Update Deadline
            </button>

            <a href="index.php" class="btn btn-light">
                Cancel
            </a>

        </div>

    </form>

</section>

<?php page_footer(); ?>