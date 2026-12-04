<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') redirect('login');
try {
    validate_csrf();
    $action=(string)($_POST['action']??'');
    if ($action==='logout') {
        $_SESSION=[];
        if (ini_get('session.use_cookies')) {
            $p=session_get_cookie_params();
            setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
        }
        session_destroy();
        session_start();
        redirect('login');
    }
    if ($action==='register') {
        $name=trim((string)($_POST['name']??''));
        $student=trim((string)($_POST['student_id']??''));
        $email=strtolower(trim((string)($_POST['email']??'')));
        $pw=(string)($_POST['password']??'');
        if (mb_strlen($name)<2 || mb_strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<6 || strlen($pw)>200 || !preg_match('/^[A-Za-z0-9-]{3,20}$/',$student)) {
            throw new RuntimeException('Enter a valid name, email, student ID, and password of at least 6 characters.');
        }
        $domain=(string)($config['allowed_email_domain']??'');
        if ($domain && !str_ends_with($email,'@'.$domain)) {
            throw new RuntimeException('Use your university student email address.');
        }
        $role=fetch_one("SELECT role_id FROM role WHERE role_name='Student'");
        if (!$role) throw new RuntimeException('Student role is not configured.');
        $stmt=db()->prepare('INSERT INTO user (role_id,student_id,full_name,email,password_hash) VALUES (?,?,?,?,?)');
        $stmt->execute([(int)$role['role_id'],$student,$name,$email,password_hash($pw,PASSWORD_BCRYPT)]);
        flash('Registration successful! Please sign in with your new account.');
        redirect('login');
    }
    if ($action==='login') {
        $email=strtolower(trim((string)($_POST['email']??'')));
        $pw=(string)($_POST['password']??'');
        $selectedRole=(string)($_POST['portal_role']??'student');
        if (($_SESSION['failed_logins']??0)>=8) {
            throw new RuntimeException('Too many login attempts this session. Close the browser and try again.');
        }
        $row=fetch_one('SELECT u.user_id,u.full_name,u.password_hash,u.account_status,r.role_name FROM user u JOIN role r ON u.role_id=r.role_id WHERE LOWER(u.email)=?',[$email]);
        $valid_pw = $row && (password_verify($pw,$row['password_hash']) || hash('sha256',$pw)===$row['password_hash'] || $pw===$row['password_hash']);
        if (!$row || $row['account_status']!=='Active' || !$valid_pw) {
            $_SESSION['failed_logins']=($_SESSION['failed_logins']??0)+1;
            throw new RuntimeException('Incorrect email or password.');
        }
        if ($selectedRole==='admin' && $row['role_name']!=='Admin') {
            throw new RuntimeException('This account does not have Administrator access.');
        }
        if ($selectedRole==='student' && $row['role_name']==='Admin') {
            throw new RuntimeException('Please switch to the Admin tab to sign in as Administrator.');
        }
        $_SESSION['failed_logins']=0;
        session_regenerate_id(true);
        $_SESSION['auth']=['id'=>(int)$row['user_id'],'name'=>$row['full_name'],'role'=>$row['role_name']];
        redirect($row['role_name']==='Admin' ? 'admin' : 'rooms');
    }
    throw new RuntimeException('Unknown request.');
} catch (PDOException $ex) {
    flash($ex->getCode()==='23000'?'That email or student ID is already registered.':'Database error. Contact the project administrator.','error');
    redirect(($_POST['action']??'')==='register'?'register':'login');
} catch (RuntimeException $ex) {
    flash($ex->getMessage(),'error');
    redirect(($_POST['action']??'')==='register'?'register':'login');
}


