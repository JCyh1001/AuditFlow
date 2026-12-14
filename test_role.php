<?php

require_once __DIR__ . "/authentication/auth.php";

requireLogin();

?>

<!DOCTYPE html>
<html>
<head>
    <title>AuditFlow Role Test</title>
</head>

<body>

<h2>AuditFlow Role Testing</h2>

<p>
    Name:
    <?php echo htmlspecialchars($_SESSION["full_name"] ?? ""); ?>
</p>

<p>
    Username:
    <?php echo htmlspecialchars($_SESSION["username"] ?? ""); ?>
</p>

<p>
    Role:
    <?php echo htmlspecialchars(currentRole() ?? ""); ?>
</p>

<hr>

<h3>Permission Testing</h3>

<?php if (hasRole("Partner")): ?>

    <p>Partner Access Granted</p>

<?php elseif (hasRole("Manager")): ?>

    <p>Manager Access Granted</p>

<?php elseif (hasRole("Staff")): ?>

    <p>Staff Access Granted</p>

<?php else: ?>

    <p>Unknown Role</p>

<?php endif; ?>

</body>
</html>