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

page('Staff planner');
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

<div class="scroll">
    <table>
        <thead>
            <tr>
                <th>Staff</th>
                <th>Available</th>
                <th>Allocated</th>
                <th>Remaining</th>
                <th>Warning</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($staff as $s): ?>
                <?php $remaining = $s['weekly_capacity'] - $s['allocated']; ?>
                <tr>
                    <td><?= h($s['full_name']) ?></td>
                    <td><?= h($s['weekly_capacity']) ?></td>
                    <td><?= h($s['allocated']) ?></td>
                    <td><?= h($remaining) ?></td>
                    <td class="warning">
                        <?= $remaining < 0 ? 'Over-allocated by ' . h(-$remaining) . ' hours' : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($manager): ?>
    <h2>Allocate hours</h2>
    <form method="post" action="planner.php?week=<?= h($week) ?>">
        <?php token(); ?>
        <input type="hidden" name="action" value="allocate">

        <label>
            Staff
            <select name="staff_id" id="allocation-staff" required>
                <?php foreach ($staff as $s): ?>
                    <option value="<?= h($s['staff_id']) ?>">
                        <?= h($s['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Assigned engagement
            <select name="engagement_id" id="allocation-engagement" required>
                <option value="">Select assigned engagement</option>
                <?php foreach ($assignments as $a): ?>
                    <option data-staff="<?= h($a['staff_id']) ?>" value="<?= h($a['engagement_id']) ?>">
                        <?= h($a['engagement_name'] . ' — ' . $a['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <p id="assignment-message" class="warning" hidden>
            No engagement assigned to this staff member. Assign staff in Engagement Management first.
        </p>

        <label>
            Hours
            <input type="number" name="hours" min="0.01" max="168" step="0.01" required>
        </label>

        <button type="submit" id="allocate-button">Allocate</button>
    </form>

    <h2>Set weekly capacity</h2>
    <form method="post" action="planner.php?week=<?= h($week) ?>">
        <?php token(); ?>
        <input type="hidden" name="action" value="capacity">

        <select name="staff_id">
            <?php foreach ($staff as $s): ?>
                <option value="<?= h($s['staff_id']) ?>">
                    <?= h($s['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="number" name="hours" min="0" max="168" step="0.01" required>

        <button type="submit">Save capacity</button>
    </form>
<?php endif; ?>

<script>
    const staffSelect = document.getElementById('allocation-staff');

    if (staffSelect) {
        const engagementSelect = document.getElementById('allocation-engagement');
        const allocateButton = document.getElementById('allocate-button');
        const assignmentMessage = document.getElementById('assignment-message');
        const options = Array.from(engagementSelect.options).slice(1);

        function refresh() {
            engagementSelect.replaceChildren(new Option('Select assigned engagement', ''));

            const matches = options.filter(o => o.dataset.staff === staffSelect.value);
            matches.forEach(o => engagementSelect.append(o.cloneNode(true)));

            const hasMatches = matches.length > 0;
            engagementSelect.disabled = !hasMatches;
            allocateButton.disabled = !hasMatches;
            assignmentMessage.hidden = hasMatches;
        }

        staffSelect.addEventListener('change', refresh);
        refresh();
    }
</script>

</body>
</html>
