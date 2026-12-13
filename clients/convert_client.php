<?php
require_once "../config/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid Lead ID.");
}

// Get lead information
$stmt = $conn->prepare("SELECT * FROM leads WHERE lead_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$lead = $stmt->get_result()->fetch_assoc();

if (!$lead) {
    die("Lead not found.");
}

if ($lead["status"] === "Converted") {
    die("This lead has already been converted.");
}

$error = "";
$registration_no = "";

// Convert lead to client
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registration_no = trim($_POST["registration_no"] ?? "");

    if ($registration_no === "") {

        $error = "Registration Number is required.";

    } else {

        // Check duplicate company name
        $checkCompany = $conn->prepare(
            "SELECT client_id FROM clients
             WHERE LOWER(company_name) = LOWER(?)"
        );

        $checkCompany->bind_param("s", $lead["company_name"]);
        $checkCompany->execute();

        if ($checkCompany->get_result()->fetch_assoc()) {

            $error = "Client already exists.";

        } else {

            // Check duplicate registration number
            $checkReg = $conn->prepare(
                "SELECT client_id FROM clients
                 WHERE registration_no = ?"
            );

            $checkReg->bind_param("s", $registration_no);
            $checkReg->execute();

            if ($checkReg->get_result()->fetch_assoc()) {

                $error = "Registration Number already exists.";

            } else {

                try {

                    $conn->begin_transaction();

                    // Insert new client
                    $insert = $conn->prepare(
                        "INSERT INTO clients
                        (company_name, registration_no, email, phone)
                        VALUES (?, ?, ?, ?)"
                    );

                    $insert->bind_param(
                        "ssss",
                        $lead["company_name"],
                        $registration_no,
                        $lead["email"],
                        $lead["phone"]
                    );

                    $insert->execute();

                    $client_id = $conn->insert_id;

                    // Update lead status
                    $update = $conn->prepare(
                        "UPDATE leads
                         SET status = 'Converted',
                             converted_client_id = ?
                         WHERE lead_id = ?"
                    );

                    $update->bind_param("ii", $client_id, $id);
                    $update->execute();

                    $conn->commit();

                    header("Location: clients.php");
                    exit;

                } catch (Throwable $e) {

                    $conn->rollback();
                    $error = "Conversion failed. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Convert Lead | AuditFlow</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263445;
}

.page {
    max-width: 850px;
    margin: 50px auto;
    padding: 20px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    font-size: 28px;
    color: #172b4d;
    margin-bottom: 8px;
}

.header p {
    color: #718096;
    font-size: 14px;
}

.card {
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 25px;
    color: #172b4d;
}

.info-box {
    background: #f5f7fb;
    padding: 20px;
    border-radius: 9px;
    margin-bottom: 25px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 11px 0;
    border-bottom: 1px solid #e5eaf1;
    font-size: 14px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #718096;
    font-weight: 600;
}

.info-value {
    color: #263445;
    text-align: right;
    overflow-wrap: anywhere;
}

label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
    color: #40516a;
}

input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce3ec;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #3578e5;
    box-shadow: 0 0 0 3px rgba(53,120,229,0.1);
}

.help-text {
    color: #8793a5;
    font-size: 12px;
    margin-top: 8px;
}

.error {
    background: #fff0f0;
    color: #d93025;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

.button-group {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 30px;
    padding-top: 22px;
    border-top: 1px solid #edf0f5;
}

.btn {
    padding: 12px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1d4ed8;
}

.btn-secondary {
    background: #edf1f7;
    color: #40516a;
}

.btn-secondary:hover {
    background: #dfe6ef;
}

@media (max-width: 600px) {

    .page {
        margin: 20px auto;
    }

    .card {
        padding: 22px;
    }

    .info-row {
        flex-direction: column;
        gap: 5px;
    }

    .info-value {
        text-align: left;
    }

    .button-group {
        flex-direction: column-reverse;
    }

    .btn {
        text-align: center;
        width: 100%;
    }
}

</style>
</head>

<body>

<div class="page">

    <div class="header">
        <h1>Convert Lead to Client</h1>
        <p>Dashboard / Leads / Convert Lead</p>
    </div>

    <div class="card">

        <div class="card-title">
            Lead Information
        </div>

        <div class="info-box">

            <div class="info-row">
                <span class="info-label">Lead ID</span>
                <span class="info-value">
                    <?php echo htmlspecialchars($lead["lead_id"]); ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Company Name</span>
                <span class="info-value">
                    <?php echo htmlspecialchars($lead["company_name"]); ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Contact Person</span>
                <span class="info-value">
                    <?php echo htmlspecialchars($lead["contact_person"] ?? ""); ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Email</span>
                <span class="info-value">
                    <?php echo htmlspecialchars($lead["email"] ?? ""); ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Phone</span>
                <span class="info-value">
                    <?php echo htmlspecialchars($lead["phone"] ?? ""); ?>
                </span>
            </div>

        </div>

        <div class="card-title">
            Client Registration
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Registration Number *</label>

            <input
                type="text"
                name="registration_no"
                placeholder="Enter company registration number"
                value="<?php echo htmlspecialchars($registration_no); ?>"
                required
            >

            <p class="help-text">
                Enter a unique company registration number to complete conversion.
            </p>

            <div class="button-group">

                <a href="leads.php" class="btn btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary">
                    Confirm Conversion
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>