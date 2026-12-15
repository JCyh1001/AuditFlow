<?php

$basePath = $basePath ?? "";
$activePage = $activePage ?? "";

?>

<div class="sidebar">

    <div class="logo">AuditFlow</div>

    <div class="logo-sub">
        Audit & Tax Management System
    </div>

    <div class="menu">

        <div class="menu-title">Main Menu</div>

        <a href="<?= $basePath ?>index.php"
           class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
            ▦ Dashboard
        </a>

        <a href="<?= $basePath ?>clients/leads.php"
           class="<?= $activePage === 'leads' ? 'active' : '' ?>">
            ♧ Leads
        </a>

        <a href="<?= $basePath ?>clients/clients.php"
           class="<?= $activePage === 'clients' ? 'active' : '' ?>">
            ▣ Clients
        </a>

        <div class="menu-title">Management</div>

        <a href="<?= $basePath ?>engagements/edit_engagement.php"
           class="<?= $activePage === 'engagements' ? 'active' : '' ?>">
            ▤ Engagements
        </a>

        <a href="<?= $basePath ?>staff_planner/planner.php"
           class="<?= $activePage === 'staff_planner' ? 'active' : '' ?>">
            ♙ Staff Planning
        </a>

        <a href="<?= $basePath ?>timesheets/timesheets.php"
           class="<?= $activePage === 'timesheets' ? 'active' : '' ?>">
            ◷ Timesheets
        </a>

        <a href="<?= $basePath ?>tax_deadlines/index.php"
           class="<?= $activePage === 'tax_deadlines' ? 'active' : '' ?>">
            ▣ Tax Deadlines
            <span class="coming-soon">Soon</span>
        </a>

    </div>

</div>