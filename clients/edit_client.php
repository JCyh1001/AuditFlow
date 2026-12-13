<?php
require_once "../config/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid Client ID.");
}

// Get client information
$stmt = $conn->prepare("SELECT * FROM clients WHERE client_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$client = $stmt->get_result()->fetch_assoc();

if (!$client) {
    die("Client not found.");
}

$error = "";

// Update client
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $company_name = trim($_POST["company_name"] ?? "");
    $registration_no = trim($_POST["registration_no"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($company_name === "" || $registration_no === "") {
        $error = "Company Name and Registration Number are required.";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";

    } else {

        $check = $conn->prepare(
            "SELECT client_id FROM clients
             WHERE registration_no = ? AND client_id != ?"
        );

        $check->bind_param("si", $registration_no, $id);
        $check->execute();

        if ($check->get_result()->fetch_assoc()) {
            $error = "Registration Number already exists.";

        } else {

            $update = $conn->prepare(
                "UPDATE clients
                 SET company_name = ?,
                     registration_no = ?,
                     email = ?,
                     phone = ?,
                     address = ?
                 WHERE client_id = ?"
            );

            $update->bind_param(
                "sssssi",
                $company_name,
                $registration_no,
                $email,
                $phone,
                $address,
                $id
            );

            if ($update->execute()) {
                header("Location: clients.php");
                exit;
            } else {
                $error = "Failed to update client.";
            }
        }
    }

    // Keep entered values
    $client["company_name"] = $company_name;
    $client["registration_no"] = $registration_no;
    $client["email"] = $email;
    $client["phone"] = $phone;
    $client["address"] = $address;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Client | AuditFlow</title>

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

/* Main layout */

.page {
    max-width: 850px;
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

/* Form card */

.form-card {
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

/* Form */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.full-width {
    grid-column: span 2;
}

label {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
    color: #40516a;
}

input, textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce3ec;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
    background: #ffffff;
    transition: 0.2s;
}

input:focus, textarea:focus {
    border-color: #3578e5;
    box-shadow: 0 0 0 3px rgba(53,120,229,0.1);
}

textarea {
    min-height: 100px;
    resize: vertical;
}

/* Error message */

.error {
    background: #fff0f0;
    color: #d93025;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

/* Buttons */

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

/* Responsive */

@media (max-width: 600px) {

    .page {
        margin: 20px auto;
    }

    .form-card {
        padding: 22px;
    }

    .form-grid {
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

    <div class="header">
        <h1>Edit Client</h1>
        <p>Dashboard / Clients / Edit Client</p>
    </div>

    <div class="form-card">

        <div class="card-title">
            Client Information
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group full-width">
                    <label>Company Name *</label>
                    <input
                        type="text"
                        name="company_name"
                        value="<?php echo htmlspecialchars($client["company_name"] ?? ""); ?>"
                        placeholder="Enter company name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Registration Number *</label>
                    <input
                        type="text"
                        name="registration_no"
                        value="<?php echo htmlspecialchars($client["registration_no"] ?? ""); ?>"
                        placeholder="Enter registration number"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($client["email"] ?? ""); ?>"
                        placeholder="example@email.com"
                    >
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="text"
                        name="phone"
                        value="<?php echo htmlspecialchars($client["phone"] ?? ""); ?>"
                        placeholder="Enter phone number"
                    >
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea
                        name="address"
                        placeholder="Enter company address"
                    ><?php echo htmlspecialchars($client["address"] ?? ""); ?></textarea>
                </div>

            </div>

            <div class="button-group">

                <a href="clients.php" class="btn btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>