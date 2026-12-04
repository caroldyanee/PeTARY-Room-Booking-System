<?php
declare(strict_types=1);
$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) { http_response_code(503); exit('Configuration missing. Copy config.example.php to config.php.'); }
$config = require $cfgFile;
date_default_timezone_set($config['timezone'] ?? 'Asia/Kuching');
if (session_status() === PHP_SESSION_NONE) {
    session_name('PETARYSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>($config['base_path'] ?: '/'),'secure'=>(bool)($config['session_secure'] ?? false),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function path(string $resource=''): string { global $config; return rtrim($config['base_path'], '/') . '/' . ltrim($resource, '/'); }
function db(): PDO {
    global $config;
    static $pdo;
    if (!isset($pdo)) {
        $dsn = 'mysql:host='.$config['db_host'].';port='.$config['db_port'].';dbname='.$config['db_name'].';charset=utf8mb4';
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    }
    return $pdo;
}
function e(?string $s): string {return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
function csrf(): string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));}
function validate_csrf(): void {if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) throw new RuntimeException('Security token expired. Please refresh the page.');}
function me(): ?array {return $_SESSION['auth'] ?? null;}
function require_login(): array {if (!me()) {header('Location: '.path('index.php?page=login')); exit;} return me();}
function is_admin(): bool {return (me()['role'] ?? '') === 'Admin';}
function require_admin(): array {$user=require_login(); if (!is_admin()) {http_response_code(403); exit('Access denied');} return $user;}
function redirect(string $page='dashboard'): never {header('Location: '.path('index.php?page='.$page)); exit;}
function count_unread(int $uid): int {$stmt=db()->prepare('SELECT COUNT(*) FROM notification WHERE user_id=? AND is_read=0');$stmt->execute([$uid]);return (int)$stmt->fetchColumn();}
function flash(string $message, string $kind='success'): void {$_SESSION['flash']=['message'=>$message,'kind'=>$kind];}
function get_flash(): ?array {$msg=$_SESSION['flash']??null;unset($_SESSION['flash']);return $msg;}
function fetch_all(string $sql, array $params=[]): array {$s=db()->prepare($sql);$s->execute($params);return $s->fetchAll();}
function fetch_one(string $sql, array $params=[]): ?array {$s=db()->prepare($sql);$s->execute($params);return $s->fetch() ?: null;}
function valid_date_time(string $day,string $start,string $end): bool {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$day);$a=DateTimeImmutable::createFromFormat('!H:i',$start);$b=DateTimeImmutable::createFromFormat('!H:i',$end);
    return $date && $date->format('Y-m-d')===$day && $a && $b && $a->format('H:i')===$start && $b->format('H:i')===$end && $start < $end && ($day.' '.$start) > date('Y-m-d H:i');
}
function check_conflict(PDO $pdo,int $roomId,string $day,string $start,string $end,int $exclude=0): bool {
    $stmt=$pdo->prepare("SELECT COUNT(*) FROM booking WHERE room_id=? AND booking_date=? AND booking_status IN ('Pending','Approved') AND start_time < ? AND end_time > ? AND booking_id <> ?");
    $stmt->execute([$roomId,$day,$end,$start,$exclude]);
    if ((int)$stmt->fetchColumn() > 0) return true;
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM room_availability WHERE room_id=? AND availability_date=? AND start_time < ? AND end_time > ?');
    $stmt->execute([$roomId,$day,$end,$start]);return (int)$stmt->fetchColumn() > 0;
}
function add_log(PDO $pdo,int $bookingId,int $actor,string $action,?string $before,?string $after): void {
    $stmt=$pdo->prepare('INSERT INTO booking_log (booking_id,changed_by,action,previous_status,new_status) VALUES (?,?,?,?,?)');$stmt->execute([$bookingId,$actor,$action,$before,$after]);
}
function add_note(PDO $pdo,int $uid,?int $bookingId,string $message,string $type): void {
    $stmt=$pdo->prepare('INSERT INTO notification (user_id,booking_id,notification_message,notification_type) VALUES (?,?,?,?)');$stmt->execute([$uid,$bookingId,$message,$type]);
}
function current_user_from_db(): ?array {
    if (!me()) return null;
    $row=fetch_one('SELECT u.user_id,u.full_name,u.account_status,r.role_name FROM user u JOIN role r ON r.role_id=u.role_id WHERE u.user_id=?', [(int)me()['id']]);
    if (!$row || $row['account_status']!=='Active') {unset($_SESSION['auth']);return null;}
    $_SESSION['auth']['role']=$row['role_name']; $_SESSION['auth']['name']=$row['full_name'];return $_SESSION['auth'];
}
if (me()) current_user_from_db();
