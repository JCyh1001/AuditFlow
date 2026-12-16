<?php

require_once __DIR__ . '/../includes/workforce.php';

$error = '';

$week = $_GET['week'] ?? date('Y-m-d', strtotime('monday this week'));

if (!is_string($week) || !validDate($week)) {
    $week = date('Y-m-d');
}

$week = date('Y-m-d', strtotime('monday this week', strtotime($week)));
$weekEnd = date('Y-m-d', strtotime($week . ' +6 days'));


/* =====================================================
   HANDLE POST REQUEST
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        checkPost();

        if (!$manager) {
            throw new RuntimeException('Manager access required.');
        }

        $sid = (int) ($_POST['staff_id'] ?? 0);
        $action = $_POST['action'] ?? '';

        if (!rows(
            "SELECT staff_id FROM staff WHERE staff_id = ? AND status = 'Active'",
            'i',
            $sid
        )) {
            throw new RuntimeException('Invalid staff.');
        }

        if ($action === 'capacity') {

            query(
                'UPDATE staff SET weekly_capacity = ? WHERE staff_id = ?',
                'di',
                numberHours($_POST['hours'] ?? '', 168, true),
                $sid
            );

        } elseif ($action === 'allocate') {

            $eid = (int) ($_POST['engagement_id'] ?? 0);

            $hours = numberHours($_POST['hours'] ?? '', 168);

            if (!rows(
                'SELECT id FROM engagement_staff WHERE engagement_id = ? AND staff_id = ?',
                'ii',
                $eid,
                $sid
            )) {
                throw new RuntimeException(
                    'Staff must be assigned to this engagement first.'
                );
            }

            query(
                'INSERT INTO allocations (engagement_id, staff_id, week_start, allocated_hours)
                 VALUES (?, ?, ?, ?)',
                'iisd',
                $eid,
                $sid,
                $week,
                $hours
            );

        } else {

            throw new RuntimeException('Invalid action.');

        }

        header('Location: planner.php?week=' . urlencode($week));
        exit;

    } catch (Throwable $e) {

        $error = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to save allocation.';

    }

}


/* =====================================================
   GET STAFF DATA
===================================================== */

$staff = rows(
    "SELECT
        s.staff_id,
        s.full_name,
        s.weekly_capacity,
        COALESCE(SUM(a.allocated_hours), 0) AS allocated

     FROM staff s

     LEFT JOIN allocations a
        ON a.staff_id = s.staff_id
        AND a.week_start = ?

     WHERE s.status = 'Active'

     GROUP BY
        s.staff_id,
        s.full_name,
        s.weekly_capacity

     ORDER BY s.full_name",

    's',
    $week
);


/* =====================================================
   GET ENGAGEMENT ASSIGNMENTS
===================================================== */

$assignments = rows(
    "SELECT
        es.staff_id,
        es.engagement_id,
        s.full_name,
        e.engagement_name

     FROM engagement_staff es

     JOIN staff s
        ON s.staff_id = es.staff_id

     JOIN engagements e
        ON e.engagement_id = es.engagement_id

     WHERE s.status = 'Active'"
);


/* =====================================================
   CALCULATE SUMMARY
===================================================== */

$totalStaff = count($staff);

$totalCapacity = 0;
$totalAllocated = 0;
$totalRemaining = 0;
$overAllocated = 0;

foreach ($staff as $s) {

    $capacity = (float) $s['weekly_capacity'];
    $allocated = (float) $s['allocated'];

    $remaining = $capacity - $allocated;

    $totalCapacity += $capacity;
    $totalAllocated += $allocated;
    $totalRemaining += $remaining;

    if ($remaining < 0) {
        $overAllocated++;
    }

}


/* =====================================================
   USER INFORMATION
===================================================== */

$fullName = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'Staff';


/* =====================================================
   FORMAT PLANNING PERIOD
===================================================== */

$periodStart = date('d M Y', strtotime($week));
$periodEnd = date('d M Y', strtotime($weekEnd));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Planning | AuditFlow</title>

    <link rel="stylesheet" href="../assets/style.css?v=4">

</head>

<body class="staff-planner-page">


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

        <a href="../engagements/edit_engagement.php">
            ▤ Engagements
        </a>

        <a href="planner.php" class="active">
            ♙ Staff Planning
        </a>

        <a href="../timesheets/timesheets.php">
            ◷ Timesheets
        </a>

        <a href="../tax_deadlines/index.php">
            ▣ Tax Deadlines
        </a>

    </div>

</div>


<!-- ==================================================
     MAIN CONTENT
================================================== -->

<div class="main">


    <!-- TOPBAR -->

    <div class="topbar">

        <div class="staff-topbar-heading">

            <h1>Staff Planning</h1>

            <p>
                Dashboard / Staff Planning
            </p>

        </div>


        <div class="user-info">

            <div class="staff-user-details">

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

    <div class="staff-page-header">

        <div class="staff-header-left">

            <div class="staff-heading">

                <h2>
                    Staff Allocation Overview
                </h2>

                <p>
                    Monitor weekly staff capacity and manage engagement workload.
                </p>

            </div>


            <div class="staff-navigation-buttons">

    <a
        href="../index.php"
        class="staff-btn staff-btn-primary"
    >
        ← Dashboard
    </a>

    <a
        href="../timesheets/timesheets.php"
        class="staff-btn staff-btn-primary"
    >
        View Timesheets →
    </a>

</div>

        </div>

    </div>


    <!-- ==================================================
         ERROR MESSAGE
    ================================================== -->

    <?php if ($error): ?>

        <div class="staff-alert">

            <strong>Unable to complete request</strong>

            <p><?= h($error) ?></p>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         WEEK FILTER & SELECTED PERIOD
    ================================================== -->

    <div class="staff-period-layout">


        <!-- WEEK FILTER -->

        <div class="staff-filter-card">

            <div class="staff-filter-info">

                <h3>
                    Weekly Planning Period
                </h3>

                <p>
                    Select a date to view its corresponding working week.
                </p>

            </div>


            <form method="get" class="staff-week-form">

                <div class="staff-week-field">

                    <label for="week">
                        Select Week
                    </label>

                    <input
                        type="date"
                        id="week"
                        name="week"
                        value="<?= h($week) ?>"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="staff-btn staff-btn-primary"
                >
                    View Week
                </button>

            </form>

        </div>


        <!-- SELECTED PLANNING PERIOD -->

        <div class="staff-period">

            <div class="staff-period-top">

                <div>

                    <span class="staff-period-label">
                        Selected Planning Period
                    </span>

                    <h3>
                        Weekly Overview
                    </h3>

                </div>

                <span class="staff-period-icon">
                    ◷
                </span>

            </div>


            <div class="staff-period-dates">

                <div class="staff-period-date">

                    <span>START DATE</span>

                    <strong>
                        <?= h($periodStart) ?>
                    </strong>

                </div>


                <div class="staff-period-divider"></div>


                <div class="staff-period-date">

                    <span>END DATE</span>

                    <strong>
                        <?= h($periodEnd) ?>
                    </strong>

                </div>

            </div>


            <div class="staff-period-footer">

                Monday – Sunday

            </div>

        </div>

    </div>


    <!-- ==================================================
         SUMMARY CARDS
    ================================================== -->

    <div class="staff-stats">


        <!-- ACTIVE STAFF -->

        <div class="staff-stat-card staff-stat-active">

            <div class="staff-stat-top">

                <div class="staff-stat-icon">
                    ♙
                </div>

                <span class="staff-stat-label">
                    Active Staff
                </span>

            </div>

            <div class="staff-stat-number">
                <?= $totalStaff ?>
            </div>

            <div class="staff-stat-note">
                Registered active employees
            </div>

        </div>


        <!-- WEEKLY CAPACITY -->

        <div class="staff-stat-card staff-stat-capacity">

            <div class="staff-stat-top">

                <div class="staff-stat-icon">
                    ◷
                </div>

                <span class="staff-stat-label">
                    Weekly Capacity
                </span>

            </div>

            <div class="staff-stat-number">

                <?= number_format($totalCapacity, 2) ?>

                <span class="staff-stat-unit">
                    hrs
                </span>

            </div>

            <div class="staff-stat-note">
                Total available hours
            </div>

        </div>


        <!-- ALLOCATED HOURS -->

        <div class="staff-stat-card staff-stat-allocated">

            <div class="staff-stat-top">

                <div class="staff-stat-icon">
                    ▤
                </div>

                <span class="staff-stat-label">
                    Allocated Hours
                </span>

            </div>

            <div class="staff-stat-number">

                <?= number_format($totalAllocated, 2) ?>

                <span class="staff-stat-unit">
                    hrs
                </span>

            </div>

            <div class="staff-stat-note">
                Total assigned workload
            </div>

        </div>


        <!-- REMAINING HOURS -->

        <div class="staff-stat-card staff-stat-remaining">

            <div class="staff-stat-top">

                <div class="staff-stat-icon">
                    ✓
                </div>

                <span class="staff-stat-label">
                    Remaining Hours
                </span>

            </div>

            <div class="staff-stat-number">

                <?= number_format($totalRemaining, 2) ?>

                <span class="staff-stat-unit">
                    hrs
                </span>

            </div>

            <div class="staff-stat-note">
                Remaining staff capacity
            </div>

        </div>


    </div>


    <!-- ==================================================
         STAFF ALLOCATION TABLE
    ================================================== -->

    <div class="staff-card">

        <div class="staff-card-header">

            <div>

                <h3>
                    Weekly Staff Overview
                </h3>

                <p>
                    Review staff capacity and allocated working hours.
                </p>

            </div>


            <span class="staff-record-label">
                <?= $totalStaff ?> Staff Records
            </span>

        </div>


        <div class="staff-table-wrapper">

            <table class="staff-table">

                <thead>

                    <tr>

                        <th>Staff Member</th>

                        <th>Weekly Capacity</th>

                        <th>Allocated Hours</th>

                        <th>Remaining Hours</th>

                        <th>Workload Status</th>

                    </tr>

                </thead>


                <tbody>

                <?php if (!empty($staff)): ?>

                    <?php foreach ($staff as $s): ?>

                        <?php

                        $capacity = (float) $s['weekly_capacity'];

                        $allocated = (float) $s['allocated'];

                        $remaining = $capacity - $allocated;

                        $percentage = $capacity > 0
                            ? min(($allocated / $capacity) * 100, 100)
                            : 0;

                        ?>

                        <tr>

                            <td>

                                <strong class="staff-name">
                                    <?= h($s['full_name']) ?>
                                </strong>

                            </td>


                            <td>
                                <?= number_format($capacity, 2) ?> hrs
                            </td>


                            <td>

                                <strong>
                                    <?= number_format($allocated, 2) ?> hrs
                                </strong>

                                <div class="staff-progress">

                                    <div
                                        class="staff-progress-bar"
                                        style="width: <?= $percentage ?>%;"
                                    ></div>

                                </div>

                            </td>


                            <td>

                                <strong class="<?= $remaining < 0 ? 'staff-negative' : 'staff-positive' ?>">

                                    <?= number_format($remaining, 2) ?> hrs

                                </strong>

                            </td>


                            <td>

                                <?php if ($remaining < 0): ?>

                                    <span class="staff-status staff-status-danger">
                                        Over-allocated
                                    </span>

                                <?php elseif ($remaining == 0): ?>

                                    <span class="staff-status staff-status-neutral">
                                        Fully Allocated
                                    </span>

                                <?php else: ?>

                                    <span class="staff-status staff-status-success">
                                        Available
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>

                    <tr>

                        <td colspan="5" class="staff-empty">

                            <h3>No Active Staff Found</h3>

                            <p>
                                There are currently no active staff records available.
                            </p>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ==================================================
         MANAGER MANAGEMENT
    ================================================== -->

    <?php if ($manager): ?>


        <div class="staff-management-grid">


            <!-- ALLOCATE HOURS -->

            <div class="staff-card">

                <div class="staff-card-header">

                    <div>

                        <h3>
                            Allocate Working Hours
                        </h3>

                        <p>
                            Assign staff members to their existing engagements.
                        </p>

                    </div>

                </div>


                <form
                    method="post"
                    action="planner.php?week=<?= h($week) ?>"
                    class="staff-form"
                >

                    <?php token(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="allocate"
                    >


                    <div class="staff-form-group">

                        <label for="allocation-staff">
                            Staff Member
                        </label>

                        <select
                            name="staff_id"
                            id="allocation-staff"
                            required
                        >

                            <?php foreach ($staff as $s): ?>

                                <option value="<?= h($s['staff_id']) ?>">

                                    <?= h($s['full_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="staff-form-group">

                        <label for="allocation-engagement">
                            Assigned Engagement
                        </label>

                        <select
                            name="engagement_id"
                            id="allocation-engagement"
                            required
                        >

                            <option value="">
                                Select assigned engagement
                            </option>

                            <?php foreach ($assignments as $a): ?>

                                <option
                                    data-staff="<?= h($a['staff_id']) ?>"
                                    value="<?= h($a['engagement_id']) ?>"
                                >

                                    <?= h($a['engagement_name'] . ' — ' . $a['full_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <p
                        id="assignment-message"
                        class="staff-form-warning"
                        hidden
                    >

                        No engagement assigned to this staff member.
                        Assign staff in Engagement Management first.

                    </p>


                    <div class="staff-form-group">

                        <label for="allocation-hours">
                            Working Hours
                        </label>

                        <input
                            type="number"
                            id="allocation-hours"
                            name="hours"
                            min="0.01"
                            max="168"
                            step="0.01"
                            placeholder="Enter allocated hours"
                            required
                        >

                    </div>


                    <div class="staff-form-actions">

                        <button
                            type="submit"
                            id="allocate-button"
                            class="staff-btn staff-btn-primary"
                        >
                            Allocate Hours
                        </button>

                    </div>

                </form>

            </div>



            <!-- SET CAPACITY -->

            <div class="staff-card">

                <div class="staff-card-header">

                    <div>

                        <h3>
                            Set Weekly Capacity
                        </h3>

                        <p>
                            Update the maximum working hours for each staff member.
                        </p>

                    </div>

                </div>


                <form
                    method="post"
                    action="planner.php?week=<?= h($week) ?>"
                    class="staff-form"
                >

                    <?php token(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="capacity"
                    >


                    <div class="staff-form-group">

                        <label for="capacity-staff">
                            Staff Member
                        </label>

                        <select
                            name="staff_id"
                            id="capacity-staff"
                            required
                        >

                            <?php foreach ($staff as $s): ?>

                                <option
                                    value="<?= h($s['staff_id']) ?>"
                                    data-capacity="<?= h($s['weekly_capacity']) ?>"
                                >

                                    <?= h($s['full_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="staff-form-group">

                        <label for="capacity-hours">
                            Weekly Capacity (Hours)
                        </label>

                        <input
                            type="number"
                            id="capacity-hours"
                            name="hours"
                            min="0"
                            max="168"
                            step="0.01"
                            placeholder="Enter weekly capacity"
                            required
                        >

                    </div>


                    <div class="staff-capacity-note">

                        Maximum allowed capacity: 168 hours per week.

                    </div>


                    <div class="staff-form-actions">

                        <button
                            type="submit"
                            class="staff-btn staff-btn-primary"
                        >
                            Save Capacity
                        </button>

                    </div>

                </form>

            </div>


        </div>


    <?php endif; ?>


    <!-- ==================================================
         COPYRIGHT
    ================================================== -->

    <div class="staff-copyright">

        © <?= date('Y') ?> AuditFlow. All rights reserved.

    </div>


</div>


<!-- ==================================================
     JAVASCRIPT
================================================== -->

<script>

const staffSelect = document.getElementById('allocation-staff');

if (staffSelect) {

    const engagementSelect = document.getElementById('allocation-engagement');

    const allocateButton = document.getElementById('allocate-button');

    const assignmentMessage = document.getElementById('assignment-message');

    const options = Array.from(engagementSelect.options).slice(1);


    function refresh() {

        engagementSelect.replaceChildren(
            new Option('Select assigned engagement', '')
        );

        const matches = options.filter(
            option => option.dataset.staff === staffSelect.value
        );

        matches.forEach(option => {
            engagementSelect.append(option.cloneNode(true));
        });

        const hasMatches = matches.length > 0;

        engagementSelect.disabled = !hasMatches;

        allocateButton.disabled = !hasMatches;

        assignmentMessage.hidden = hasMatches;

    }


    staffSelect.addEventListener('change', refresh);

    refresh();

}


// Automatically display existing weekly capacity

const capacityStaff = document.getElementById('capacity-staff');

if (capacityStaff) {

    const capacityInput = document.getElementById('capacity-hours');

    function updateCapacity() {

        const selected = capacityStaff.options[capacityStaff.selectedIndex];

        capacityInput.value = selected.dataset.capacity;

    }

    capacityStaff.addEventListener('change', updateCapacity);

    updateCapacity();

}

</script>


</body>
</html>