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
function page($title){
    echo '<!doctype html>
    <html>
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>'.h($title).'</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        table{width:100%;border-collapse:collapse;background:white}
        td,th{padding:12px;border-bottom:1px solid #ddd;text-align:left}
        form{max-width:700px;margin:12px 0}
        td form{padding:0;box-shadow:none;margin:0}
        .warning{color:#b45309;font-weight:bold}
        .scroll{overflow:auto}
        nav{display:flex;gap:20px;flex-wrap:wrap}
    </style>
    </head>
    <body>
        <nav>
            <a href="../index.php">Dashboard</a>
            <a href="../staff-planner/planner.php">Staff planner</a>
            <a href="../timesheets/timesheets.php">Timesheets</a>
            <a href="../authentication/logout.php">Logout</a>
        </nav>
        <h1>'.h($title).'</h1>
    </body>
</html>';
}
function notice($error){
    if($error)echo '<p class="warning">'.h($error).'</p>';
}
