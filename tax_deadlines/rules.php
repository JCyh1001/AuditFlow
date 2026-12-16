<?php

require_once __DIR__ . '/_bootstrap.php';

$rules = $conn->query("
    SELECT *
    FROM tax_rule_configs
    ORDER BY rule_id
");

page_header('CP204 Prototype Rules');

?>

<!-- ==================================================
     PAGE HEADER
================================================== -->

<div class="leads-page-header">

    <div class="leads-header-left">

        <div class="leads-heading">

            <h2>CP204 Rules</h2>

            <p>
                View the configured tax milestone rules used by AuditFlow.
            </p>

        </div>

    </div>

    <div class="leads-header-right">

        <a href="index.php" class="btn btn-secondary">
            Back to Deadlines
        </a>

    </div>

</div>


<!-- ==================================================
     PROTOTYPE INFORMATION
================================================== -->


    <p>
        These rules are demonstration configurations for the AuditFlow
        prototype only. They are not official tax filing guidance.
    </p>

</div>


<!-- ==================================================
     RULES SECTION
================================================== -->

<div class="rules-section-heading">

    <div>

        <h2>Configured Rules</h2>

        <p>
            Review each configured milestone and its reminder settings.
        </p>

    </div>

    <span class="rules-count">
        <?= $rules ? (int)$rules->num_rows : 0 ?> Rules
    </span>

</div>


<!-- ==================================================
     RULE CARDS - 2 X 2 GRID
================================================== -->

<div class="rules-grid">

    <?php if ($rules && $rules->num_rows > 0): ?>

        <?php $ruleNumber = 1; ?>

        <?php while ($r = $rules->fetch_assoc()): ?>

            <div class="rules-large-card">

                <!-- CARD HEADER -->

                <div class="rules-card-top">

                    <span class="rules-card-number">
                        RULE <?= str_pad($ruleNumber, 2, '0', STR_PAD_LEFT) ?>
                    </span>

                    <span class="rules-card-code">
                        <?= h($r['rule_code']) ?>
                    </span>

                </div>


                <!-- RULE TITLE -->

                <div class="rules-card-title">

                    <h3>
                        <?= h($r['milestone_name']) ?>
                    </h3>

                </div>


                <div class="rules-card-divider"></div>


                <!-- RULE DETAILS -->

                <div class="rules-detail-grid">

                    <div class="rules-detail-item">

                        <span class="rules-detail-label">
                            Offset Months
                        </span>

                        <strong>
                            <?= (int)$r['offset_months'] ?>
                        </strong>

                    </div>


                    <div class="rules-detail-item">

                        <span class="rules-detail-label">
                            Offset Days
                        </span>

                        <strong>
                            <?= (int)$r['offset_days'] ?>
                        </strong>

                    </div>


                    <div class="rules-detail-item rules-reminder-item">

                        <span class="rules-detail-label">
                            Reminder Before Due Date
                        </span>

                        <strong>
                            <?= (int)$r['reminder_lead_days'] ?> Days
                        </strong>

                    </div>

                </div>


                <!-- DISCLAIMER -->

                <div class="rules-card-note">

                    <span class="rules-note-label">
                        Rule Disclaimer
                    </span>

                    <p>
                        <?= h($r['disclaimer_note']) ?>
                    </p>

                </div>

            </div>

            <?php $ruleNumber++; ?>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="rules-empty">
            No rules configured.
        </div>

    <?php endif; ?>

</div>


<!-- ==================================================
     GENERATE DEADLINES
================================================== -->

<section class="leads-card rules-generate-section">

    <div class="leads-card-header">

        <div>

            <h2>Generate Deadlines</h2>

            <p>
                Generate prototype deadlines using the configured rules.
            </p>

        </div>

    </div>


    <form
        method="POST"
        action="generate_deadlines.php"
        class="rules-generate-form"
    >

        <!-- ENGAGEMENT -->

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


        <!-- COMMENCEMENT DATE -->

        <div class="field">

            <label>Commencement Date</label>

            <input
                type="date"
                name="commencement_date"
                required
            >

        </div>


        <!-- ASSIGNED STAFF -->

        <div class="field">

            <label>Assigned Staff</label>

            <select name="assigned_staff_id">

                <option value="0">Unassigned</option>

                <?php

                $staff = $conn->query("
                    SELECT staff_id, full_name
                    FROM staff
                    ORDER BY full_name
                ");

                while ($s = $staff->fetch_assoc()):

                ?>

                    <option value="<?= (int)$s['staff_id'] ?>">
                        <?= h($s['full_name']) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>


        <!-- GENERATE BUTTON -->

        <div class="rules-generate-action">

            <button type="submit" class="btn btn-primary">
                Generate Deadlines
            </button>

        </div>

    </form>

</section>


<?php page_footer(); ?>