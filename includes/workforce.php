<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../authentication/auth.php';
require_once __DIR__.'/hours.php';
requireLogin();
function query($sql,$types='',...$args){
    global $conn; 
    $s=$conn->prepare($sql); 
    if($types) $s->bind_param($types,...$args); 
    $s->execute(); 
    return $s;
}
function rows($sql,$types='',...$args){
    return query($sql,$types,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function h($v){
    return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
}

$me=rows('SELECT u.staff_id,u.role FROM users u JOIN staff s ON s.staff_id=u.staff_id WHERE u.user_id=? AND s.status=\'Active\'','i',$_SESSION['user_id'])[0]??null;
if(!$me)
    {http_response_code(403);
    exit('Inactive account');
}

$staffId=(int)$me['staff_id']; $manager=in_array($me['role'],['Manager','Partner'],true);
$_SESSION['workforce_csrf'] ??= bin2hex(random_bytes(32));
function token(){
    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['workforce_csrf']).'">';
}
function checkPost(){
    if(!hash_equals($_SESSION['workforce_csrf'],$_POST['csrf']??'')) 
        throw new RuntimeException('Invalid request token.');
    }
function validDate($v){
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    return $d && $d->format('Y-m-d')===$v;
}
function numberHours($v,$max,$zero=false){
    if(!is_numeric($v)||!is_finite((float)$v)||(float)$v> $max||($zero?(float)$v<0:(float)$v<=0))
        throw new RuntimeException('Invalid hours.');
        return round((float)$v,2);        
}
function page($title, $active, $subtitle){
    $links = [
        'dashboard' => ['../index.php', 'Dashboard'],
        'leads' => ['../clients/leads.php', 'Leads'],
        'clients' => ['../clients/clients.php', 'Clients'],
        'planner' => ['../staff_planner/planner.php', 'Staff Planner'],
        'timesheets' => ['../timesheets/timesheets.php', 'Timesheets'],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> | AuditFlow</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .workforce-content { max-width: 1200px; margin-inline: auto; }
        .workforce-content > form { max-width: 700px; }
        .workforce-content h2 { font-size: 16px; margin-top: 24px; }
        .workforce-content td form { padding: 0; margin: 0; border: 0; background: transparent; }
        .workforce-content td button { margin: 2px 0; }
        .workforce-content .warning { color: #92400e; font-weight: 600; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">AuditFlow</div>
        <div class="logo-sub">Audit &amp; Tax Management</div>
        <nav class="menu" aria-label="Main navigation">
            <?php foreach ($links as $key => [$url, $label]): ?>
                <a href="<?= h($url) ?>" <?= $key === $active ? 'class="active" aria-current="page"' : '' ?>>
                    <?= h($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="main">
        <div class="workforce-content">
            <header class="topbar">
                <div>
                    <h1><?= h($title) ?></h1>
                    <p class="subtitle"><?= h($subtitle) ?></p>
                </div>
                <div class="user-info">
                    <div class="user-details">
                        <div class="user-name"><?= h($_SESSION['full_name'] ?? 'User') ?></div>
                        <div class="user-role"><?= h($_SESSION['role'] ?? 'Staff') ?></div>
                    </div>
                    <a class="logout-btn" href="../authentication/logout.php">Logout</a>
                </div>
            </header>
    <?php
}
function notice($error){
    if($error)echo '<p class="warning">'.h($error).'</p>';
}