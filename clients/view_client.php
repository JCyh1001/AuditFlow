<?php
require_once "../config/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid Client ID.");
}

// Get client information
$stmt = $conn->prepare(
    "SELECT * FROM clients WHERE client_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$client = $stmt->get_result()->fetch_assoc();

if (!$client) {
    die("Client not found.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Client Details | AuditFlow</title>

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
    max-width: 950px;
    margin: 50px auto;
    padding: 20px;
}

/* Header */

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

/* Profile Card */

.profile-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    overflow: hidden;
}

/* Profile Header */

.profile-header {
    background: #172b4d;
    color: white;
    padding: 30px;
}

.profile-header h2 {
    font-size: 23px;
    margin-bottom: 10px;
}

.profile-header p {
    font-size: 14px;
    color: #cbd5e1;
}

/* Client ID */

.client-id {
    display: inline-block;
    background: #e8f0ff;
    color: #2563eb;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    margin-top: 15px;
}

/* Details */

.details-section {
    padding: 30px;
}

.section-title {
    font-size: 17px;
    color: #172b4d;
    font-weight: bold;
    margin-bottom: 22px;
}

.details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.detail-item {
    border-bottom: 1px solid #edf0f5;
    padding-bottom: 15px;
}

.detail-label {
    color: #718096;
    font-size: 13px;
    margin-bottom: 8px;
}

.detail-value {
    font-size: 15px;
    color: #263445;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.full-width {
    grid-column: span 2;
}

/* Buttons */

.button-group {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding: 22px 30px;
    border-top: 1px solid #edf0f5;
}

.btn {
    display: inline-block;
    padding: 12px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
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

/* Responsive */

@media (max-width: 600px) {

    .page {
        margin: 20px auto;
    }

    .profile-header {
        padding: 22px;
    }

    .details-section {
        padding: 22px;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: span 1;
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

    <!-- Page Header -->

    <div class="header">

        <h1>Client Details</h1>

        <p>Dashboard / Clients / Client Details</p>

    </div>

    <!-- Profile Card -->

    <div class="profile-card">

        <div class="profile-header">

            <h2>
                <?php echo htmlspecialchars($client["company_name"]); ?>
            </h2>

            <p>Registered Client</p>

            <span class="client-id">
                CLIENT <?php echo htmlspecialchars($client["client_id"]); ?>
            </span>

        </div>

        <div class="details-section">

            <div class="section-title">
                Company Information
            </div>

            <div class="details-grid">

                <div class="detail-item">

                    <div class="detail-label">
                        Company Name
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($client["company_name"]); ?>
                    </div>

                </div>

                <div class="detail-item">

                    <div class="detail-label">
                        Registration Number
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($client["registration_no"] ?? "Not provided"); ?>
                    </div>

                </div>

                <div class="detail-item">

                    <div class="detail-label">
                        Email Address
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($client["email"] ?: "Not provided"); ?>
                    </div>

                </div>

                <div class="detail-item">

                    <div class="detail-label">
                        Phone Number
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($client["phone"] ?: "Not provided"); ?>
                    </div>

                </div>

                <div class="detail-item full-width">

                    <div class="detail-label">
                        Company Address
                    </div>

                    <div class="detail-value">
                        <?php echo nl2br(htmlspecialchars($client["address"] ?: "Not provided")); ?>
                    </div>

                </div>

                <div class="detail-item full-width">

                    <div class="detail-label">
                        Created Date
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($client["created_at"] ?? "Not available"); ?>
                    </div>

                </div>

            </div>

        </div>

        <div class="button-group">

            <a href="clients.php" class="btn btn-secondary">
                Back to Clients
            </a>

            <a
                href="edit_client.php?id=<?php echo $client['client_id']; ?>"
                class="btn btn-primary">
                Edit Client
            </a>

        </div>

    </div>

</div>

</body>

</html>