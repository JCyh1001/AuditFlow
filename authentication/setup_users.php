<?php

require_once "../config/database.php";

$accounts = [
    [
        "name" => "Daniel Tan",
        "username" => "partner",
        "password" => "Demo@123",
        "role" => "Partner"
    ],
    [
        "name" => "Sarah Lim",
        "username" => "manager",
        "password" => "Demo@123",
        "role" => "Manager"
    ],
    [
        "name" => "Jason Lee",
        "username" => "jason",
        "password" => "Demo@123",
        "role" => "Staff"
    ],
    [
        "name" => "Emily Wong",
        "username" => "emily",
        "password" => "Demo@123",
        "role" => "Staff"
    ]
];

foreach ($accounts as $account) {

    $name = $account["name"];
    $username = $account["username"];
    $password = password_hash(
        $account["password"],
        PASSWORD_DEFAULT
    );
    $role = $account["role"];

    // Find staff ID
    $stmt = $conn->prepare("
        SELECT staff_id
        FROM staff
        WHERE full_name = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $name);
    $stmt->execute();

    $staff = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$staff) {
        echo htmlspecialchars($name) . " - Staff not found.<br>";
        continue;
    }

    $staffId = $staff["staff_id"];

    // Check existing account
    $stmt = $conn->prepare("
        SELECT user_id
        FROM users
        WHERE username = ? OR staff_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("si", $username, $staffId);
    $stmt->execute();

    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {

        $stmt = $conn->prepare("
            UPDATE users
            SET username = ?, password_hash = ?, role = ?
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "sssi",
            $username,
            $password,
            $role,
            $existing["user_id"]
        );

    } else {

        $stmt = $conn->prepare("
            INSERT INTO users
            (staff_id, username, password_hash, role)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isss",
            $staffId,
            $username,
            $password,
            $role
        );
    }

    if ($stmt->execute()) {
        echo "Account ready: " . htmlspecialchars($username) . "<br>";
    } else {
        echo "Error: " . htmlspecialchars($stmt->error) . "<br>";
    }

    $stmt->close();
}

echo "<br>Setup completed.";

?>