<?php

require_once __DIR__ . '/../includes/workforce.php';

$error = '';
$week = $_GET['week'] ?? date('Y-m-d', strtotime('monday this week'));

if (!is_string($week) || !validDate($week)) {
    $week = date('Y-m-d');
}

$week = date('Y-m-d', strtotime('monday this week', strtotime($week)));
$weekEnd = date('Y-m-d', strtotime($week . ' +6 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        checkPost();

        if (!$manager) {
            throw new RuntimeException('Manager access required.');
        }

        $sid = (int) ($_POST['staff_id'] ?? 0);
        $action = $_POST['action'] ?? '';

        if (!rows("SELECT staff_id FROM staff WHERE staff_id = ? AND status = 'Active'", 'i', $sid)) {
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

            if (!rows('SELECT id FROM engagement_staff WHERE engagement_id = ? AND staff_id = ?', 'ii', $eid, $sid)) {
                throw new RuntimeException('Staff must be assigned to this engagement first.');
            }

            query(
                'INSERT INTO allocations (engagement_id, staff_id, week_start, allocated_hours) VALUES (?, ?, ?, ?)',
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
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to save allocation.';
    }
}

$staff = rows(
    "SELECT s.staff_id, s.full_name, s.weekly_capacity, COALESCE(SUM(a.allocated_hours), 0) AS allocated
     FROM staff s
     LEFT JOIN allocations a ON a.staff_id = s.staff_id AND a.week_start = ?
     WHERE s.status = 'Active'
     GROUP BY s.staff_id, s.full_name, s.weekly_capacity
     ORDER BY s.full_name",
    's',
    $week
);

$assignments = rows(
    "SELECT es.staff_id, es.engagement_id, s.full_name, e.engagement_name
     FROM engagement_staff es
     JOIN staff s ON s.staff_id = es.staff_id
     JOIN engagements e ON e.engagement_id = es.engagement_id
     WHERE s.status = 'Active'"
);

page('Staff Planner', 'planner', 'Weekly capacity and engagement allocations');
notice($error);
?>

<form method="get">
    <label>
        Select any date in the week
        <input type="date" name="week" value="<?= h($week) ?>" required>
    </label>
    <button type="submit">View week</button>
</form>

<p>Showing <?= h($week) ?> to <?= h($weekEnd) ?></p>
