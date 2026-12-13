<?php
require_once "../config/database.php";

$error = "";

$company_name = "";
$contact_person = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $company_name = trim($_POST["company_name"] ?? "");
    $contact_person = trim($_POST["contact_person"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($company_name === "") {
        $error = "Company Name is required.";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $error = "Invalid email format.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO leads
            (company_name, contact_person, email, phone, status)
            VALUES (?, ?, ?, ?, 'New')"
        );

        $stmt->bind_param(
            "ssss",
            $company_name,
            $contact_person,
            $email,
            $phone
        );

        if ($stmt->execute()) {
            header("Location: leads.php");
            exit;
        } else {
            $error = "Failed to add lead.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Lead | AuditFlow</title>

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

input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce3ec;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
    background: white;
}

input:focus {
    border-color: #3578e5;
    box-shadow: 0 0 0 3px rgba(53,120,229,0.1);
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
        <h1>Add New Lead</h1>
        <p>Dashboard / Leads / Add Lead</p>
    </div>

    <div class="form-card">

        <div class="card-title">
            Lead Information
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
                        placeholder="Enter company name"
                        value="<?php echo htmlspecialchars($company_name); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Contact Person</label>

                    <input
                        type="text"
                        name="contact_person"
                        placeholder="Enter contact person"
                        value="<?php echo htmlspecialchars($contact_person); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="example@email.com"
                        value="<?php echo htmlspecialchars($email); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        placeholder="Enter phone number"
                        value="<?php echo htmlspecialchars($phone); ?>"
                    >

                </div>

            </div>

            <div class="button-group">

                <a href="leads.php" class="btn btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary">
                    Save Lead
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>