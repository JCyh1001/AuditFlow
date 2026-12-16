<?php

require_once __DIR__ . '/_bootstrap.php';

/*
|--------------------------------------------------------------------------
| Validate Request
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with('Invalid request.', 'error');
}

/*
|--------------------------------------------------------------------------
| Get Form Data
|--------------------------------------------------------------------------
*/

$engagementId = (int)($_POST['engagement_id'] ?? 0);

$staffId = (int)($_POST['assigned_staff_id'] ?? 0);

$comm = $_POST['commencement_date'] ?? '';

/*
|--------------------------------------------------------------------------
| Validate Input
|--------------------------------------------------------------------------
*/

if ($engagementId < 1 || !valid_date($comm)) {
    redirect_with('Invalid engagement or commencement date.', 'error');
}

/*
|--------------------------------------------------------------------------
| Get Engagement Information
|--------------------------------------------------------------------------
*/

$q = $conn->prepare("
    SELECT client_id
    FROM engagements
    WHERE engagement_id = ?
");

$q->bind_param('i', $engagementId);

$q->execute();

$eng = $q->get_result()->fetch_assoc();

if (!$eng) {
    redirect_with('Engagement not found.', 'error');
}

$clientId = (int)$eng['client_id'];

/*
|--------------------------------------------------------------------------
| Generate Tax Deadlines
|--------------------------------------------------------------------------
*/

$sql = "
    INSERT INTO tax_deadlines
    (
        client_id,
        engagement_id,
        milestone_type,
        due_date,
        assigned_staff_id,
        rule_id,
        commencement_date,
        status
    )

    SELECT
        ?,
        ?,
        r.milestone_name,

        DATE_ADD(
            DATE_ADD(?, INTERVAL r.offset_months MONTH),
            INTERVAL r.offset_days DAY
        ),

        NULLIF(?, 0),
        r.rule_id,
        ?,

        CASE

            WHEN DATE_ADD(
                DATE_ADD(?, INTERVAL r.offset_months MONTH),
                INTERVAL r.offset_days DAY
            ) < CURDATE()

            THEN 'Overdue'

            ELSE 'Upcoming'

        END

    FROM tax_rule_configs r

    WHERE NOT EXISTS (

        SELECT 1

        FROM tax_deadlines d

        WHERE d.engagement_id = ?
        AND d.rule_id = r.rule_id

    )
";

/*
|--------------------------------------------------------------------------
| Execute Query
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    'iisissi',
    $clientId,
    $engagementId,
    $comm,
    $staffId,
    $comm,
    $comm,
    $engagementId
);

if ($stmt->execute()) {

    redirect_with(
        $stmt->affected_rows . ' deadline(s) generated successfully.'
    );

}

redirect_with(
    'Generation failed: ' . $stmt->error,
    'error'
);