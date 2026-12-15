<?php

$fullName = $_SESSION["full_name"] ?? "User";
$role = $_SESSION["role"] ?? "Staff";

$pageTitle = $pageTitle ?? "AuditFlow";
$pageSubtitle = $pageSubtitle ?? "Audit & Tax Management System";

$basePath = $basePath ?? "";

function auditFlowEscape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<link rel="stylesheet"
      href="<?= $basePath ?>assets/style.css">

<div class="main">

    <div class="topbar">

        <div>

            <h1><?= auditFlowEscape($pageTitle) ?></h1>

            <p class="subtitle">
                <?= auditFlowEscape($pageSubtitle) ?>
            </p>

        </div>

        <div class="user-info">

            <div class="user-details">

                <div class="user-name">
                    <?= auditFlowEscape($fullName) ?>
                </div>

                <div class="user-role">
                    <?= auditFlowEscape($role) ?>
                </div>

            </div>

            <a
                href="<?= $basePath ?>authentication/logout.php"
                class="logout-btn"
                onclick="return confirm('Are you sure you want to logout?');"
            >
                Logout
            </a>

        </div>

    </div>