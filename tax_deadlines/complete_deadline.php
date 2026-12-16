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

$error = '';

$ref = $d['evidence_ref_no'] ?? '';
$path = $d['evidence_file_path'] ?? '';
$notes = $d['completion_notes'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $ref = trim($_POST['evidence_ref_no'] ?? '');

    $path = trim($_POST['evidence_file_path'] ?? '');

    $notes = trim($_POST['completion_notes'] ?? '');

    $q = $conn->prepare("
        UPDATE tax_deadlines

        SET
            status = 'Completed',
            evidence_ref_no = NULLIF(?, ''),
            evidence_file_path = NULLIF(?, ''),
            completion_notes = NULLIF(?, ''),
            completed_at = NOW()

        WHERE deadline_id = ?
    ");

    $q->bind_param('sssi', $ref, $path, $notes, $id);

    if ($q->execute()) {

        redirect_with('Deadline completed successfully.');

    } else {

        $error = $q->error;

    }
}

page_header('Complete Deadline');

?>

<section class="panel deadline-form-panel">

    <div class="deadline-form-header">

        <div>
            <h2>Complete Deadline</h2>

            <p>
                Record the completion evidence and notes for this deadline.
            </p>
        </div>

    </div>

    <div class="deadline-summary">

        <div class="deadline-summary-item">
            <span>Milestone</span>
            <strong><?= h($d['milestone_type']) ?></strong>
        </div>

        <div class="deadline-summary-item">
            <span>Due Date</span>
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

            <label>Evidence Reference Number</label>

            <input
                type="text"
                name="evidence_ref_no"
                maxlength="100"
                value="<?= h($ref) ?>"
                placeholder="Enter evidence reference number"
            >

        </div>

        <div class="field">

            <label>Evidence File Path</label>

            <input
                type="text"
                name="evidence_file_path"
                value="<?= h($path) ?>"
                placeholder="Enter evidence file path"
            >

        </div>

        <div class="field full">

            <label>Completion Notes</label>

            <textarea
                name="completion_notes"
                rows="5"
                placeholder="Enter additional completion notes..."
            ><?= h($notes) ?></textarea>

        </div>

        <div class="field full actions">

            <button type="submit" class="btn">
                Confirm Completion
            </button>

            <a href="index.php" class="btn btn-light">
                Cancel
            </a>

        </div>

    </form>

</section>

<?php page_footer(); ?>