<?php
// Run through PHP CLI ONLY: php scripts/create_admin.php admin@example.test "Admin Name"
if (PHP_SAPI !== 'cli') {http_response_code(403);exit('CLI only');}
require dirname(__DIR__).'/bootstrap.php';
$email=strtolower(trim((string)($argv[1]??'')));$name=trim((string)($argv[2]??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)||$name==='') {fwrite(STDERR,"Usage: php scripts/create_admin.php admin@example.test 'Admin Name'\n");exit(1);}
if (!function_exists('stream_get_line')) exit('CLI password input not supported');
echo 'Enter a NEW admin password (min 12 chars): ';
$password=trim((string)fgets(STDIN));
if(strlen($password)<12){fwrite(STDERR,"Password too short.\n");exit(1);}
$role=fetch_one("SELECT role_id FROM role WHERE role_name='Admin'");
if(!$role) exit('Missing Admin role');
$s=db()->prepare('INSERT INTO user(role_id,student_id,full_name,email,password_hash) VALUES(?,NULL,?,?,?)');
$s->execute([$role['role_id'],$name,$email,password_hash($password,PASSWORD_BCRYPT)]);
echo "Admin account created. Never commit passwords or config.php.\n";
