<?php

require_once __DIR__ . '/_bootstrap.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $client = (int)($_POST['client_id'] ?? 0);
    $engagement = (int)($_POST['engagement_id'] ?? 0);
    $staffId = (int)($_POST['assigned_staff_id'] ?? 0);
    $milestone = trim($_POST['milestone_type'] ?? '');
    $due = $_POST['due_date'] ?? '';
    $comm = $_POST['commencement_date'] ?? null;

    if (
        $client < 1 ||
        $milestone === '' ||
        !valid_date($due) ||
        ($comm && !valid_date($comm))
    ) {

        $error = 'Please complete all required fields correctly.';

    } else {

        $status = $due < date('Y-m-d')
            ? 'Overdue'
            : 'Upcoming';

        $stmt = $conn->prepare("
            INSERT INTO tax_deadlines
            (
                client_id,
                engagement_id,
                milestone_type,
                due_date,
                assigned_staff_id,
                commencement_date,
                status
            )
            VALUES (?, NULLIF(?,0), ?, ?, NULLIF(?,0), NULLIF(?,''), ?)
        ");

        $stmt->bind_param(
            'iississ',
            $client,
            $engagement,
            $milestone,
            $due,
            $staffId,
            $comm,
            $status
        );

        if ($stmt->execute()) {

            redirect_with('Deadline created successfully.');

        } else {

            $error = $stmt->error;

        }
    }
}

page_header('Add Deadline');

?>

<section class="panel deadline-form-panel">

    <div class="deadline-form-header">

        <div>
            <h2>Add New Deadline</h2>
            <p>Create and assign a tax deadline for a client.</p>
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
                        <?= (($_POST['client_id'] ?? '') == $c['client_id']) ? 'selected' : '' ?>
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
                        <?= (($_POST['engagement_id'] ?? '0') == $e['engagement_id']) ? 'selected' : '' ?>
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
                placeholder="Enter milestone name"
                value="<?= h($_POST['milestone_type'] ?? '') ?>"
                required
            >

        </div>

        <div class="field">

            <label>Due Date <span class="required">*</span></label>

            <input
                type="date"
                name="due_date"
                value="<?= h($_POST['due_date'] ?? '') ?>"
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
                        <?= (($_POST['assigned_staff_id'] ?? '0') == $s['staff_id']) ? 'selected' : '' ?>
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
                value="<?= h($_POST['commencement_date'] ?? '') ?>"
            >

        </div>

        <div class="field full actions">

            <button type="submit" class="btn">
                Save Deadline
            </button>

            <a href="index.php" class="btn btn-light">
                Cancel
            </a>

        </div>

    </form>

</section>

<?php page_footer(); ?>