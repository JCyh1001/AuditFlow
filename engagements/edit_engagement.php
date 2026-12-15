<?php

require_once __DIR__ . '/../authentication/auth.php';
requireRole(['Manager', 'Partner']);

require_once __DIR__ . '/../config/database.php';

/* =====================================================
   HELPER FUNCTIONS
===================================================== */

function h($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function validDate($v)
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

/* =====================================================
   USER INFORMATION
===================================================== */

$fullName = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'Staff';

/* =====================================================
   GET DATA
===================================================== */

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

$clients = $conn->query(
    'SELECT client_id, company_name FROM clients ORDER BY company_name'
)->fetch_all(MYSQLI_ASSOC);

$staff = $conn->query(
    "SELECT staff_id, full_name FROM staff
     WHERE status='Active'
     ORDER BY full_name"
)->fetch_all(MYSQLI_ASSOC);

$managers = $conn->query("
    SELECT s.staff_id, s.full_name
    FROM staff s
    JOIN users u ON u.staff_id = s.staff_id
    WHERE s.status = 'Active'
    AND u.role IN ('Manager', 'Partner')
    ORDER BY s.full_name
")->fetch_all(MYSQLI_ASSOC);

$statuses = ['Planning', 'In Progress', 'Completed', 'On Hold'];

/* =====================================================
   DEFAULT VALUES
===================================================== */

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

/* =====================================================
   LOAD EXISTING ENGAGEMENT
===================================================== */

if ($id) {

    $stmt = $conn->prepare(
        'SELECT * FROM engagements WHERE engagement_id = ?'
    );

    $stmt->bind_param('i', $id);
    $stmt->execute();

    $r = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$r) {
        http_response_code(404);
        exit('Engagement not found.');
    }

    $stmt = $conn->prepare(
        'SELECT staff_id FROM engagement_staff WHERE engagement_id = ?'
    );

    $stmt->bind_param('i', $id);
    $stmt->execute();

    $selected = array_map(
        'intval',
        array_column(
            $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
            'staff_id'
        )
    );

    $stmt->close();
}

/* =====================================================
   CSRF TOKEN
===================================================== */

$_SESSION['engagement_csrf'] ??= bin2hex(random_bytes(32));

/* =====================================================
   HANDLE FORM SUBMISSION
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['engagement_csrf'],
        (string)($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    foreach (array_keys($r) as $k) {

        if (isset($_POST[$k]) && is_string($_POST[$k])) {
            $r[$k] = trim($_POST[$k]);
        }

    }

    $new = array_values(
        array_unique(
            array_map('intval', (array)($_POST['staff_ids'] ?? []))
        )
    );

    $client  = (int)$r['client_id'];
    $manager = (int)$r['manager_id'];

    $name   = $r['engagement_name'];
    $type   = $r['engagement_type'];
    $start  = $r['start_date'];
    $end    = $r['end_date'];
    $budget = $r['budgeted_hours'];
    $status = $r['status'];

    /* =================================================
       VALIDATION
    ================================================= */

    $isValidClient = in_array(
        $client,
        array_map('intval', array_column($clients, 'client_id')),
        true
    );

    $isValidManager = in_array(
        $manager,
        array_map('intval', array_column($managers, 'staff_id')),
        true
    );

    $isValidStaff = $new &&
        !array_diff(
            $new,
            array_map('intval', array_column($staff, 'staff_id'))
        );

    $isValidName = $name !== '' && strlen($name) <= 150;

    $isValidType = in_array($type, ['Audit', 'Tax'], true);

    $isValidStatus = in_array($status, $statuses, true);

    $isValidDates = validDate($start)
        && validDate($end)
        && $end >= $start;

    $isValidBudget = is_numeric($budget)
        && $budget > 0
        && $budget <= 999999.99;

    if (
        !$isValidClient ||
        !$isValidManager ||
        !$isValidStaff ||
        !$isValidName ||
        !$isValidType ||
        !$isValidStatus ||
        !$isValidDates ||
        !$isValidBudget
    ) {

        $error = 'Enter valid client, manager, staff, dates and positive budget hours.';

    } else {

        try {

            $conn->begin_transaction();

            $budget = (float)$budget;

            /* =========================================
               UPDATE OR INSERT ENGAGEMENT
            ========================================= */

            if ($id) {

                $stmt = $conn->prepare('
                    UPDATE engagements
                    SET
                        client_id = ?,
                        engagement_name = ?,
                        engagement_type = ?,
                        manager_id = ?,
                        start_date = ?,
                        end_date = ?,
                        budgeted_hours = ?,
                        status = ?
                    WHERE engagement_id = ?
                ');

                $stmt->bind_param(
                    'ississdsi',
                    $client,
                    $name,
                    $type,
                    $manager,
                    $start,
                    $end,
                    $budget,
                    $status,
                    $id
                );

            } else {

                $stmt = $conn->prepare('
                    INSERT INTO engagements (
                        client_id,
                        engagement_name,
                        engagement_type,
                        manager_id,
                        start_date,
                        end_date,
                        budgeted_hours,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');

                $stmt->bind_param(
                    'ississds',
                    $client,
                    $name,
                    $type,
                    $manager,
                    $start,
                    $end,
                    $budget,
                    $status
                );

            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Save failed');
            }

            $saved = $id ?: $conn->insert_id;

            $stmt->close();

            /* =========================================
               REMOVE OLD STAFF ASSIGNMENTS
            ========================================= */

            foreach (array_diff($selected, $new) as $sid) {

                $stmt = $conn->prepare('
                    SELECT
                        (SELECT COUNT(*)
                         FROM allocations
                         WHERE engagement_id = ?
                         AND staff_id = ?)

                        +

                        (SELECT COUNT(*)
                         FROM timesheets
                         WHERE engagement_id = ?
                         AND staff_id = ?)
                ');

                $stmt->bind_param(
                    'iiii',
                    $saved,
                    $sid,
                    $saved,
                    $sid
                );

                $stmt->execute();

                $stmt->bind_result($count);
                $stmt->fetch();

                $stmt->close();

                if ($count) {
                    throw new RuntimeException(
                        'Staff with existing work records cannot be removed.'
                    );
                }

                $stmt = $conn->prepare('
                    DELETE FROM engagement_staff
                    WHERE engagement_id = ?
                    AND staff_id = ?
                ');

                $stmt->bind_param('ii', $saved, $sid);

                if (!$stmt->execute()) {
                    throw new RuntimeException('Assignment removal failed');
                }

                $stmt->close();

            }

            /* =========================================
               ADD NEW STAFF ASSIGNMENTS
            ========================================= */

            foreach (array_diff($new, $selected) as $sid) {

                $stmt = $conn->prepare("
                    INSERT INTO engagement_staff
                    (engagement_id, staff_id, assigned_role)
                    VALUES (?, ?, 'Staff')
                ");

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

            $error = (
                $e instanceof RuntimeException &&
                !($e instanceof mysqli_sql_exception)
            )
                ? $e->getMessage()
                : 'Unable to save engagement. Check database configuration.';

        }

    }

    $selected = $new;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $id ? 'Edit' : 'Create' ?> Engagement | AuditFlow</title>

    <link rel="stylesheet" href="../assets/style.css?v=5">

</head>

<body class="engagement-page">

<!-- ==================================================
     SIDEBAR
================================================== -->

<div class="sidebar">

    <div class="logo">
        AuditFlow
    </div>

    <div class="logo-sub">
        Audit & Tax Management System
    </div>

    <div class="menu">

        <div class="menu-title">
            Main Menu
        </div>

        <a href="../index.php">
            ▦ Dashboard
        </a>

        <a href="../clients/leads.php">
            ♧ Leads
        </a>

        <a href="../clients/clients.php">
            ▣ Clients
        </a>

        <div class="menu-title">
            Management
        </div>

        <a href="engagements.php" class="active">
            ▤ Engagements
        </a>

        <a href="../staff_planner/planner.php">
            ♙ Staff Planning
        </a>

        <a href="../timesheets/timesheets.php">
            ◷ Timesheets
        </a>

        <a href="../tax_deadlines/index.php">
            ▣ Tax Deadlines
            <span class="coming-soon">Soon</span>
        </a>

    </div>

</div>


<!-- ==================================================
     MAIN CONTENT
================================================== -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div class="engagement-topbar-heading">

            <h1>Engagement Management</h1>

            <p>
                Dashboard / Engagements / <?= $id ? 'Edit' : 'Create' ?>
            </p>

        </div>

        <div class="user-info">

            <div class="engagement-user-details">

                <strong>
                    <?= h($fullName) ?>
                </strong>

                <small>
                    <?= h($role) ?>
                </small>

            </div>

            <a
                href="../authentication/logout.php"
                class="logout-btn"
                onclick="return confirm('Are you sure you want to logout?');"
            >
                Logout
            </a>

        </div>

    </div>


    <!-- ==================================================
         PAGE HEADER
    ================================================== -->

    <div class="engagement-page-header">

        <div>

            <h2>
                <?= $id ? 'Edit Engagement' : 'Create Engagement' ?>
            </h2>

            <p>
                <?= $id
                    ? 'Update engagement information and staff assignments.'
                    : 'Register a new audit or tax engagement.'
                ?>
            </p>

        </div>

        <a href="engagements.php" class="engagement-btn engagement-btn-secondary">
            ← Back to Engagements
        </a>

    </div>


    <!-- ==================================================
         ERROR MESSAGE
    ================================================== -->

    <?php if ($error): ?>

        <div class="engagement-alert">

            <strong>Unable to save engagement</strong>

            <p><?= h($error) ?></p>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         FORM CARD
    ================================================== -->

    <div class="engagement-card">

        <div class="engagement-card-header">

            <div>

                <h3>Engagement Information</h3>

                <p>
                    Complete the details below to manage this engagement.
                </p>

            </div>

            <span class="engagement-record-label">
                <?= $id ? 'Edit Record' : 'New Record' ?>
            </span>

        </div>


        <form method="post" class="engagement-form">

            <input
                type="hidden"
                name="csrf"
                value="<?= h($_SESSION['engagement_csrf']) ?>"
            >


            <!-- CLIENT -->

            <div class="engagement-form-section">

                <h4>Basic Information</h4>

                <div class="engagement-form-grid">

                    <label>

                        Client

                        <select
                            name="client_id"
                            required
                            <?= !$clients ? 'disabled' : '' ?>
                        >

                            <option value="">
                                <?= $clients
                                    ? 'Select existing client'
                                    : 'No registered clients available'
                                ?>
                            </option>

                            <?php foreach ($clients as $c): ?>

                                <option
                                    value="<?= (int)$c['client_id'] ?>"
                                    <?= $r['client_id'] == $c['client_id'] ? 'selected' : '' ?>
                                >
                                    <?= h($c['company_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>


                    <!-- ENGAGEMENT NAME -->

                    <label>

                        Engagement Name

                        <input
                            name="engagement_name"
                            maxlength="150"
                            required
                            value="<?= h($r['engagement_name']) ?>"
                            placeholder="Enter engagement name"
                        >

                    </label>


                    <!-- TYPE -->

                    <label>

                        Engagement Type

                        <select name="engagement_type">

                            <?php foreach (['Audit', 'Tax'] as $v): ?>

                                <option
                                    value="<?= h($v) ?>"
                                    <?= $r['engagement_type'] === $v ? 'selected' : '' ?>
                                >
                                    <?= h($v) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>


                    <!-- MANAGER -->

                    <label>

                        Assigned Manager

                        <select name="manager_id" required>

                            <option value="">
                                Select manager
                            </option>

                            <?php foreach ($managers as $s): ?>

                                <option
                                    value="<?= (int)$s['staff_id'] ?>"
                                    <?= $r['manager_id'] == $s['staff_id'] ? 'selected' : '' ?>
                                >
                                    <?= h($s['full_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>

                </div>

                <?php if (!$clients): ?>

                    <div class="engagement-client-notice">

                        No registered clients found.

                        <a href="../clients/leads.php">
                            Convert an existing lead into a client
                        </a>

                        or

                        <a href="../clients/add_lead.php">
                            create a lead
                        </a>

                        first, then return here.

                    </div>

                <?php endif; ?>

            </div>


            <!-- STAFF ASSIGNMENT -->

            <div class="engagement-form-section">

                <h4>Staff Assignment</h4>

                <p class="engagement-section-description">
                    Select at least one active staff member for this engagement.
                </p>

                <fieldset class="engagement-staff-fieldset">

                    <legend>Available Staff</legend>

                    <?php if ($staff): ?>

                        <div class="engagement-staff-grid">

                            <?php foreach ($staff as $s): ?>

                                <label class="engagement-staff-option">

                                    <input
                                        type="checkbox"
                                        name="staff_ids[]"
                                        value="<?= (int)$s['staff_id'] ?>"
                                        <?= in_array(
                                            (int)$s['staff_id'],
                                            $selected,
                                            true
                                        ) ? 'checked' : '' ?>
                                    >

                                    <span>
                                        <?= h($s['full_name']) ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="engagement-no-staff">
                            No active staff members available.
                        </p>

                    <?php endif; ?>

                </fieldset>

            </div>


            <!-- SCHEDULE -->

            <div class="engagement-form-section">

                <h4>Schedule & Budget</h4>

                <div class="engagement-form-grid">

                    <label>

                        Start Date

                        <input
                            type="date"
                            name="start_date"
                            required
                            value="<?= h($r['start_date']) ?>"
                        >

                    </label>


                    <label>

                        Deadline

                        <input
                            type="date"
                            name="end_date"
                            required
                            value="<?= h($r['end_date']) ?>"
                        >

                    </label>


                    <label>

                        Budgeted Hours

                        <input
                            type="number"
                            name="budgeted_hours"
                            min="0.01"
                            max="999999.99"
                            step="0.01"
                            required
                            value="<?= h($r['budgeted_hours']) ?>"
                            placeholder="e.g. 120"
                        >

                    </label>


                    <label>

                        Status

                        <select name="status">

                            <?php foreach ($statuses as $v): ?>

                                <option
                                    value="<?= h($v) ?>"
                                    <?= $r['status'] === $v ? 'selected' : '' ?>
                                >
                                    <?= h($v) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>

                </div>

            </div>


            <!-- FORM ACTIONS -->

            <div class="engagement-form-actions">

                <a
                    href="engagements.php"
                    class="engagement-btn engagement-btn-cancel"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="engagement-btn engagement-btn-primary"
                    <?= !$clients ? 'disabled' : '' ?>
                >

                    <?= $id ? 'Update Engagement' : 'Save Engagement' ?>

                </button>

            </div>

        </form>

    </div>


    <!-- COPYRIGHT -->

    <div class="engagement-copyright">

        © <?= date('Y') ?> AuditFlow. All rights reserved.

    </div>

</div>

</body>
</html>