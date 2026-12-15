<?php

require_once __DIR__ . '/_bootstrap.php';

$rules = $conn->query("
    SELECT *
    FROM tax_rule_configs
    ORDER BY rule_id
");

page_header('CP204 Prototype Rules');

?>

<section class="panel">

    <div class="panel-head">

        <h2>Configured Rules</h2>

        <a href="index.php" class="btn btn-light">
            Back to Deadlines
        </a>

    </div>

    <p class="muted">
        These rules are demonstration configurations for the AuditFlow prototype only.
        They are not official tax filing guidance.
    </p>

    <div class="rule-grid">

        <?php if ($rules && $rules->num_rows > 0): ?>

            <?php while ($r = $rules->fetch_assoc()): ?>

                <div class="rule-card">

                    <strong>
                        <?= h($r['rule_code']) ?>
                        —
                        <?= h($r['milestone_name']) ?>
                    </strong>

                    <p class="muted">
                        Offset:
                        <?= (int)$r['offset_months'] ?> months,
                        <?= (int)$r['offset_days'] ?> days
                    </p>

                    <p class="muted">
                        Reminder:
                        <?= (int)$r['reminder_lead_days'] ?> days
                    </p>

                    <p class="muted">
                        <?= h($r['disclaimer_note']) ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">No rules configured.</p>

        <?php endif; ?>

    </div>

</section>

<section class="panel">

    <h2>Generate Deadlines</h2>

    <p class="muted">
        Generate prototype deadlines using configured rules.
    </p>

    <form method="POST" action="generate_deadlines.php" class="form-grid">

        <div class="field">

            <label>Engagement</label>

            <select name="engagement_id" required>

                <?php

                $engagements = $conn->query("
                    SELECT engagement_id, engagement_name
                    FROM engagements
                    ORDER BY engagement_id DESC
                ");

                while ($e = $engagements->fetch_assoc()):

                ?>

                    <option value="<?= (int)$e['engagement_id'] ?>">
                        <?= h($e['engagement_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="field">

            <label>Commencement Date</label>

            <input type="date" name="commencement_date" required>

        </div>

        <div class="field">

            <label>Assigned Staff</label>

            <select name="assigned_staff_id">

                <option value="0">Unassigned</option>

                <?php

                $staff = $conn->query("
                    SELECT staff_id, full_name
                    FROM staff
                ");

                while ($s = $staff->fetch_assoc()):

                ?>

                    <option value="<?= (int)$s['staff_id'] ?>">
                        <?= h($s['full_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="field full">

            <button class="btn">
                Generate Deadlines
            </button>

        </div>

    </form>

</section>

<?php page_footer(); ?>