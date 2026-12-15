<?php
require_once __DIR__ . '/../authentication/auth.php';
requireRole(['Manager', 'Partner']);
require_once __DIR__ . '/../config/database.php';

function h($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function validDate($v)
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

$clients = $conn->query('SELECT client_id, company_name FROM clients ORDER BY company_name')->fetch_all(MYSQLI_ASSOC);
$staff = $conn->query("SELECT staff_id, full_name FROM staff WHERE status='Active' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);
$managers = $conn->query("
    SELECT s.staff_id, s.full_name 
    FROM staff s 
    JOIN users u ON u.staff_id = s.staff_id 
    WHERE s.status = 'Active' AND u.role IN ('Manager', 'Partner') 
    ORDER BY s.full_name
")->fetch_all(MYSQLI_ASSOC);

$statuses = ['Planning', 'In Progress', 'Completed', 'On Hold'];

$r = [
    'client_id'       => '',
    'engagement_name' => '',
    'engagement_type' => 'Audit',
    'manager_id'      => '',
    'start_date'      => date('Y-m-d'),
    'end_date'        => '',
    'budgeted_hours'  => '',
    'status'          => 'Planning'
];

$selected = [];
$error = '';

if ($id) {
    $stmt = $conn->prepare('SELECT * FROM engagements WHERE engagement_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$r) {
        http_response_code(404);
        exit('Engagement not found.');
    }

    $stmt = $conn->prepare('SELECT staff_id FROM engagement_staff WHERE engagement_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $selected = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'staff_id'));
    $stmt->close();
}

$_SESSION['engagement_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['engagement_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    foreach (array_keys($r) as $k) {
        if (isset($_POST[$k]) && is_string($_POST[$k])) {
            $r[$k] = trim($_POST[$k]);
        }
    }

    $new = array_values(array_unique(array_map('intval', (array)($_POST['staff_ids'] ?? []))));
    $client  = (int)$r['client_id'];
    $manager = (int)$r['manager_id'];
    $name    = $r['engagement_name'];
    $type    = $r['engagement_type'];
    $start   = $r['start_date'];
    $end     = $r['end_date'];
    $budget  = $r['budgeted_hours'];
    $status  = $r['status'];

    $isValidClient  = in_array($client, array_map('intval', array_column($clients, 'client_id')), true);
    $isValidManager = in_array($manager, array_map('intval', array_column($managers, 'staff_id')), true);
    $isValidStaff   = $new && !array_diff($new, array_map('intval', array_column($staff, 'staff_id')));
    $isValidName    = $name !== '' && strlen($name) <= 150;
    $isValidType    = in_array($type, ['Audit', 'Tax'], true);
    $isValidStatus  = in_array($status, $statuses, true);
    $isValidDates   = validDate($start) && validDate($end) && $end >= $start;
    $isValidBudget  = is_numeric($budget) && $budget > 0 && $budget <= 999999.99;

    if (!$isValidClient || !$isValidManager || !$isValidStaff || !$isValidName || !$isValidType || !$isValidStatus || !$isValidDates || !$isValidBudget) {
        $error = 'Enter valid client, manager, staff, dates and positive budget hours.';
    } else {
        try {
            $conn->begin_transaction();
            $budget = (float)$budget;

            if ($id) {
                $stmt = $conn->prepare('
                    UPDATE engagements 
                    SET client_id = ?, engagement_name = ?, engagement_type = ?, manager_id = ?, 
                        start_date = ?, end_date = ?, budgeted_hours = ?, status = ? 
                    WHERE engagement_id = ?
                ');
                $stmt->bind_param('ississdsi', $client, $name, $type, $manager, $start, $end, $budget, $status, $id);
            } else {
                $stmt = $conn->prepare('
                    INSERT INTO engagements (client_id, engagement_name, engagement_type, manager_id, start_date, end_date, budgeted_hours, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->bind_param('ississds', $client, $name, $type, $manager, $start, $end, $budget, $status);
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Save failed');
            }
            $saved = $id ?: $conn->insert_id;
            $stmt->close();

            // Do not remove assignments that already have allocations or timesheets.
            foreach (array_diff($selected, $new) as $sid) {
                $stmt = $conn->prepare('
                    SELECT (SELECT COUNT(*) FROM allocations WHERE engagement_id = ? AND staff_id = ?) 
                         + (SELECT COUNT(*) FROM timesheets WHERE engagement_id = ? AND staff_id = ?)
                ');
                $stmt->bind_param('iiii', $saved, $sid, $saved, $sid);
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stmt->close();

                if ($count) {
                    throw new RuntimeException('Staff with existing work records cannot be removed.');
                }

                $stmt = $conn->prepare('DELETE FROM engagement_staff WHERE engagement_id = ? AND staff_id = ?');
                $stmt->bind_param('ii', $saved, $sid);
                if (!$stmt->execute()) {
                    throw new RuntimeException('Assignment removal failed');
                }
                $stmt->close();
            }

            foreach (array_diff($new, $selected) as $sid) {
                $stmt = $conn->prepare("INSERT INTO engagement_staff (engagement_id, staff_id, assigned_role) VALUES (?, ?, 'Staff')");
                $stmt->bind_param('ii', $saved, $sid);
                if (!$stmt->execute()) {
                    throw new RuntimeException('Assignment failed');
                }
                $stmt->close();
            }

            $conn->commit();
            header('Location: engagements.php');
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = ($e instanceof RuntimeException && !($e instanceof mysqli_sql_exception))
                ? $e->getMessage()
                : 'Unable to save engagement. Check database configuration.';
        }
    }

    $selected = $new;
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Engagement | AuditFlow</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="engagement.css">
</head>

<body>
    <main class="engagement-editor">
        <a href="engagements.php">← Engagements</a>
        <h1><?= $id ? 'Edit' : 'Create' ?> Engagement</h1>

        <?php if ($error): ?>
            <p class="alert"><?= h($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['engagement_csrf']) ?>">

            <label>
                Client
                <select name="client_id" required <?= !$clients ? 'disabled' : '' ?>>
                    <option value=""><?= $clients ? 'Select existing client' : 'No registered clients available' ?></option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['client_id'] ?>" <?= $r['client_id'] == $c['client_id'] ? 'selected' : '' ?>>
                            <?= h($c['company_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <?php if (!$clients): ?>
                <p class="client-notice">No registered clients found. <a href="../clients/leads.php">Convert an existing lead into a client</a> or <a href="../clients/add_lead.php">create a lead</a> first, then return here.</p>
            <?php endif; ?>

            <label>
                Engagement name
                <input name="engagement_name" maxlength="150" required value="<?= h($r['engagement_name']) ?>">
            </label>

            <label>
                Type
                <select name="engagement_type">
                    <?php foreach (['Audit', 'Tax'] as $v): ?>
                        <option <?= $r['engagement_type'] === $v ? 'selected' : '' ?>><?= h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Manager
                <select name="manager_id" required>
                    <option value="">Select manager</option>
                    <?php foreach ($managers as $s): ?>
                        <option value="<?= $s['staff_id'] ?>" <?= $r['manager_id'] == $s['staff_id'] ? 'selected' : '' ?>>
                            <?= h($s['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <fieldset>
                <legend>Assigned staff (select at least one)</legend>
                <?php foreach ($staff as $s): ?>
                    <label class="check">
                        <input type="checkbox" name="staff_ids[]" value="<?= $s['staff_id'] ?>" <?= in_array((int)$s['staff_id'], $selected, true) ? 'checked' : '' ?>>
                        <?= h($s['full_name']) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <label>
                Start date
                <input type="date" name="start_date" required value="<?= h($r['start_date']) ?>">
            </label>

            <label>
                Deadline
                <input type="date" name="end_date" required value="<?= h($r['end_date']) ?>">
            </label>

            <label>
                Budgeted hours
                <input type="number" name="budgeted_hours" min="0.01" max="999999.99" step="0.01" required value="<?= h($r['budgeted_hours']) ?>">
            </label>

            <label>
                Status
                <select name="status">
                    <?php foreach($statuses as $v): ?>
                        <option <?= $r['status'] === $v ? 'selected' : '' ?>><?= h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button <?= !$clients ? 'disabled' : '' ?>>Save engagement</button>
        </form>
    </main>
</body>
</html>   
