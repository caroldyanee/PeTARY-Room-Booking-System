<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
$page=(string)($_GET['page']??(me()?(is_admin()?'admin':'rooms'):'login'));
$public=['login','register'];$allowed=['dashboard','rooms','bookings','notifications','admin','login','register'];
if (!in_array($page,$allowed,true)) $page='rooms';
if (!in_array($page,$public,true)) require_login();
if (me() && in_array($page,$public,true)) redirect(is_admin()?'admin':'rooms');
if ($page==='admin') require_admin();
$user=me();$uid=(int)($user['id']??0);
$rooms=[];$bookings=[];$pending=[];$blocks=[];$notes=[];$stats=[];
if ($user) {
    $rooms=fetch_all('SELECT r.*, (SELECT COUNT(*) FROM booking b WHERE b.room_id=r.room_id AND b.booking_date=CURDATE() AND b.booking_status IN (\'Pending\',\'Approved\')) today_count FROM room r ORDER BY r.room_id');
    $bookings=fetch_all('SELECT b.*,r.room_name,r.location,u.full_name FROM booking b JOIN room r ON r.room_id=b.room_id JOIN user u ON u.user_id=b.user_id '.(is_admin()?'':'WHERE b.user_id=?').' ORDER BY b.booking_date DESC,b.start_time DESC LIMIT 200',is_admin()?[]:[$uid]);
    $notes=fetch_all('SELECT * FROM notification WHERE user_id=? ORDER BY created_at DESC LIMIT 40',[$uid]);
    $stats=['total_rooms'=>count(array_filter($rooms,fn($r)=>$r['room_status']==='Active')),'my_bookings'=>(int)(fetch_one('SELECT COUNT(*) n FROM booking WHERE user_id=?',[$uid])['n']??0),'pending'=>(int)(fetch_one("SELECT COUNT(*) n FROM booking WHERE booking_status='Pending'")['n']??0)];
    if (is_admin()) {$pending=fetch_all("SELECT b.*,u.full_name,r.room_name FROM booking b JOIN user u ON u.user_id=b.user_id JOIN room r ON r.room_id=b.room_id WHERE b.booking_status='Pending' ORDER BY b.booking_date,b.start_time");$blocks=fetch_all('SELECT a.*,r.room_name FROM room_availability a JOIN room r ON r.room_id=a.room_id ORDER BY a.availability_date DESC,a.start_time DESC LIMIT 100');}
}
$flash=get_flash();
$bgUrl = file_exists(__DIR__.'/assets/library_bg.jpg') ? path('assets/library_bg.jpg') : 'https://images.unsplash.com/photo-1568667256549-094345857637?auto=format&fit=crop&w=1400&q=80';
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Academic prototype for PeTARY discussion room bookings."><meta name="csrf-token" content="<?=e(csrf())?>"><meta name="app-base" content="<?=e(rtrim(path(),'/'))?>"><title><?=e(ucfirst($page))?> · PeTARY Rooms</title><link rel="icon" type="image/png" href="https://www.unimas.my/images/logo/UNIMAS-logo.png"><link rel="stylesheet" href="<?=e(path('assets/style.css'))?>"><script defer src="<?=e(path('assets/app.js'))?>"></script></head>
<body class="<?= $user?'app-mode':'auth-mode' ?>">
<?php if ($user): ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?=e(path('index.php?page='.(is_admin()?'admin':'rooms')))?>"><img src="https://www.unimas.my/images/logo/UNIMAS-logo.png" alt="Logo UNIMAS" class="brand-logo"><span>PeTARY<span class="brand-sub">Room Booking</span></span></a>
  <div class="nav-caption">WORKSPACE</div>
  <nav aria-label="Main navigation">
    <?php foreach (['dashboard'=>'Dashboard','rooms'=>'Explore rooms','bookings'=>'My bookings','notifications'=>'Notifications'] as $key=>$label): ?>
    <a class="nav-link <?= $page===$key?'active':'' ?>" href="<?=e(path('index.php?page='.$key))?>"><span class="nav-icon"><?= ['dashboard'=>'▦','rooms'=>'▤','bookings'=>'▣','notifications'=>'♧'][$key] ?></span><?=e($label)?><?php if ($key==='notifications' && count_unread($uid)): ?><span class="count-dot"><?=count_unread($uid)?></span><?php endif ?></a>
    <?php endforeach ?>
    <?php if (is_admin()): ?><a class="nav-link <?=$page==='admin'?'active':''?>" href="<?=e(path('index.php?page=admin'))?>"><span class="nav-icon">⚙</span>Admin console</a><?php endif ?>
  </nav>
  <div class="side-bottom"><div class="avatar"><?=e(mb_strtoupper(mb_substr($user['name'],0,1)))?></div><div class="side-person"><strong><?=e($user['name'])?></strong><small><?=e($user['role'])?> account</small></div><form action="<?=e(path('auth.php'))?>" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="logout"><button class="signout" title="Log out" aria-label="Log out">↪</button></form></div>
</aside>
<div class="shell"><header class="topbar"><button class="mobile-toggle" type="button" aria-label="Toggle navigation" id="navToggle">☰</button><div><span class="breadcrumb">UNIMAS / PeTARY</span><strong class="top-title"><?=e(ucfirst($page))?></strong></div><div class="header-actions"><span class="role-pill"><?=e($user['role'])?></span><a class="icon-button" href="<?=e(path('index.php?page=notifications'))?>" title="Notifications">♧<?php if(count_unread($uid)): ?><i class="indicator"></i><?php endif ?></a></div></header><main class="content">
<?php if ($flash): ?><div class="toast <?=e($flash['kind'])?>"><?=e($flash['message'])?></div><?php endif ?>
<?php if ($page==='dashboard'): ?>
<section class="hero"><div><div class="eyebrow">YOUR CAMPUS · YOUR SPACE</div><h1>Find your focus space.</h1><p>Book a discussion room, collaborate with your group, and make the most of your time at PeTARY.</p><a class="button light" href="<?=e(path('index.php?page=rooms'))?>">Explore discussion rooms <span>↗</span></a></div><div class="hero-art" aria-hidden="true"><div class="hero-circle"><span>▤</span><small>ROOMS</small></div><span class="orb orb1"></span><span class="orb orb2"></span></div></section>
<div class="section-title"><div><span class="eyebrow muted">AT A GLANCE</span><h2>Overview</h2></div><span class="minor">Academic project prototype</span></div>
<div class="metrics"><div class="metric"><div class="metric-symbol sky">▤</div><span>Active rooms</span><strong><?= $stats['total_rooms'] ?></strong><small>Available to explore</small></div><div class="metric"><div class="metric-symbol lilac">▣</div><span>My bookings</span><strong><?= $stats['my_bookings'] ?></strong><small>Your reservation history</small></div><div class="metric"><div class="metric-symbol peach">⌛</div><span>Pending approvals</span><strong><?=is_admin()?$stats['pending']:count(array_filter($bookings,fn($b)=>$b['booking_status']==='Pending'))?></strong><small>Awaiting a decision</small></div></div>
<div class="section-title"><div><span class="eyebrow muted">DISCOVER</span><h2>Discussion rooms</h2></div><a class="text-link" href="<?=e(path('index.php?page=rooms'))?>">View all rooms →</a></div>
<div class="room-grid"><?php foreach (array_slice(array_filter($rooms,fn($r)=>$r['room_status']==='Active'),0,3) as $i=>$room): ?><article class="room-card"><div class="room-visual visual-<?=($i%3)+1?>"><span class="visual-symbol">▥</span><span class="room-chip">Room <?=e((string)$room['room_id'])?></span></div><div class="room-details"><h3><?=e($room['room_name'])?></h3><p>⌖ <?=e($room['location'])?></p><div class="room-meta"><span>♙ <?=e((string)$room['capacity'])?> people</span><span class="status active">Active</span></div><a class="button outline full" href="<?=e(path('index.php?page=rooms'))?>">View room</a></div></article><?php endforeach ?></div>
<?php elseif ($page==='rooms'): ?>
<div class="page-head"><div><span class="eyebrow muted">SPACES FOR COLLABORATION</span><h1>Explore rooms</h1><p>Choose a comfortable space for your next study session.</p></div></div>
<div class="filters"><label class="search-input"><span>⌕</span><input type="search" id="roomSearch" placeholder="Search by room name or location..."></label><select id="capacityFilter" aria-label="Filter by capacity"><option value="0">Any capacity</option><option value="4">4+ people</option><option value="6">6+ people</option><option value="8">8+ people</option><option value="10">10+ people</option></select></div>
<div class="room-grid" id="roomGrid"><?php foreach ($rooms as $i=>$room): ?><article class="room-card searchable-room" data-query="<?=e(strtolower($room['room_name'].' '.$room['location']))?>" data-capacity="<?=e((string)$room['capacity'])?>"><div class="room-visual visual-<?=($i%3)+1?>"><span class="visual-symbol">▥</span><span class="room-chip">Capacity <?=e((string)$room['capacity'])?></span></div><div class="room-details"><div class="room-top"><h3><?=e($room['room_name'])?></h3><span class="status <?= $room['room_status']==='Active'?'active':'inactive' ?>"><?=e($room['room_status'])?></span></div><p>⌖ <?=e($room['location'])?></p><p class="room-desc"><?=e($room['description'])?></p><div class="room-meta"><span>♙ <?=e((string)$room['capacity'])?> people</span><span>▦ Today: <?=e((string)$room['today_count'])?> bookings</span></div><?php if ($room['room_status']==='Active' && !is_admin()): ?><button class="button primary full book-room" data-room="<?=e((string)$room['room_id'])?>" data-name="<?=e($room['room_name'])?>">Book this room →</button><?php else: ?><button class="button outline full" disabled>Booking unavailable</button><?php endif ?></div></article><?php endforeach ?></div><p class="empty-msg" id="noRoomResults" hidden>No rooms match your search.</p>
<?php elseif ($page==='bookings'): ?>
<div class="page-head"><div><span class="eyebrow muted">YOUR RESERVATIONS</span><h1><?=is_admin()?'All bookings':'My bookings'?></h1><p>Track booking requests, schedules and approval status.</p></div><?php if(!is_admin()): ?><a class="button primary" href="<?=e(path('index.php?page=rooms'))?>">+ New booking</a><?php endif ?></div>
<div class="panel"><div class="panel-toolbar"><h2>Booking history</h2><select id="bookingFilter"><option value="all">All statuses</option><option value="Pending">Pending</option><option value="Approved">Approved</option><option value="Rejected">Rejected</option><option value="Cancelled">Cancelled</option></select></div><div class="table-scroll"><table><thead><tr><th>Booking</th><?php if(is_admin()): ?><th>Student</th><?php endif ?><th>Room</th><th>Date / time</th><th>Status</th><th>Actions</th></tr></thead><tbody id="bookingRows"><?php foreach($bookings as $b): ?><tr data-status="<?=e($b['booking_status'])?>"><td><strong>#<?=e((string)$b['booking_id'])?></strong><small><?=e($b['booking_purpose'])?></small></td><?php if(is_admin()): ?><td><?=e($b['full_name'])?></td><?php endif ?><td><?=e($b['room_name'])?></td><td><?=e($b['booking_date'])?><small><?=e(substr($b['start_time'],0,5))?> – <?=e(substr($b['end_time'],0,5))?></small></td><td><span class="status <?=e(strtolower($b['booking_status']))?>"><?=e($b['booking_status'])?></span></td><td><div class="actions"><?php if(!is_admin() && $b['booking_status']==='Pending'): ?><button class="small-button reschedule" data-booking="<?=e((string)$b['booking_id'])?>" data-room="<?=e((string)$b['room_id'])?>" data-name="<?=e($b['room_name'])?>" data-date="<?=e($b['booking_date'])?>" data-start="<?=e(substr($b['start_time'],0,5))?>" data-end="<?=e(substr($b['end_time'],0,5))?>" data-purpose="<?=e($b['booking_purpose'])?>">Edit</button><?php endif ?><?php if(!is_admin() && in_array($b['booking_status'],['Pending','Approved'],true)): ?><button class="small-button danger ajax-action" data-action="booking_cancel" data-booking_id="<?=e((string)$b['booking_id'])?>" data-confirm="Cancel this booking?">Cancel</button><?php endif ?><?php if(is_admin() && $b['booking_status']==='Pending'): ?><button class="small-button ajax-action" data-action="booking_decide" data-booking_id="<?=e((string)$b['booking_id'])?>" data-decision="Approved">Approve</button><button class="small-button danger ajax-action" data-action="booking_decide" data-booking_id="<?=e((string)$b['booking_id'])?>" data-decision="Rejected" data-confirm="Reject this request?">Reject</button><?php endif ?></div></td></tr><?php endforeach ?></tbody></table></div><?php if(!$bookings): ?><div class="empty-state">No bookings yet. <a href="<?=e(path('index.php?page=rooms'))?>">Explore rooms</a></div><?php endif ?></div>
<?php elseif ($page==='notifications'): ?>
<div class="page-head"><div><span class="eyebrow muted">STAY UPDATED</span><h1>Notifications</h1><p>Booking confirmations, decisions, and important messages.</p></div></div>
<div class="panel notes-list"><?php foreach($notes as $n): ?><article class="notification-item <?=$n['is_read']?'':'unread'?>"><div class="notice-icon">♧</div><div><strong><?=e($n['notification_type'])?></strong><p><?=e($n['notification_message'])?></p><small><?=e($n['created_at'])?></small></div><?php if(!$n['is_read']): ?><button class="small-button ajax-action" data-action="notification_read" data-notification_id="<?=e((string)$n['notification_id'])?>" data-reload="yes">Mark read</button><?php endif ?></article><?php endforeach ?><?php if(!$notes): ?><div class="empty-state">No notifications yet.</div><?php endif ?></div>
<?php elseif ($page==='admin'): ?>
<div class="page-head"><div><span class="eyebrow muted">ADMINISTRATOR WORKSPACE</span><h1>Admin console</h1><p>Review requests and manage room access.</p></div><button class="button primary" id="addRoom">+ Add room</button></div>
<div class="metrics"><div class="metric"><div class="metric-symbol sky">▤</div><span>Total rooms</span><strong><?=count($rooms)?></strong><small>Managed spaces</small></div><div class="metric"><div class="metric-symbol peach">⌛</div><span>Pending requests</span><strong><?=count($pending)?></strong><small>Require your review</small></div><div class="metric"><div class="metric-symbol lilac">▣</div><span>All bookings</span><strong><?=count($bookings)?></strong><small>Most recent 200 shown</small></div></div>
<div class="panel"><div class="panel-toolbar"><h2>Pending booking requests</h2><span class="minor">Approve or reject</span></div><div class="table-scroll"><table><thead><tr><th>Request</th><th>Student</th><th>Room</th><th>Schedule</th><th>Decision</th></tr></thead><tbody><?php foreach($pending as $b): ?><tr><td><strong>#<?=e((string)$b['booking_id'])?></strong><small><?=e($b['booking_purpose'])?></small></td><td><?=e($b['full_name'])?></td><td><?=e($b['room_name'])?></td><td><?=e($b['booking_date'])?><small><?=e(substr($b['start_time'],0,5))?>–<?=e(substr($b['end_time'],0,5))?></small></td><td><div class="actions"><button class="small-button ajax-action" data-action="booking_decide" data-booking_id="<?=e((string)$b['booking_id'])?>" data-decision="Approved">Approve</button><button class="small-button danger ajax-action" data-action="booking_decide" data-booking_id="<?=e((string)$b['booking_id'])?>" data-decision="Rejected" data-confirm="Reject this booking?">Reject</button></div></td></tr><?php endforeach ?></tbody></table></div><?php if(!$pending): ?><div class="empty-state">No requests are pending.</div><?php endif ?></div>
<div class="admin-columns"><section class="panel"><div class="panel-toolbar"><h2>Manage rooms</h2></div><?php foreach($rooms as $r): ?><div class="admin-list-row"><div><strong><?=e($r['room_name'])?></strong><small><?=e($r['location'])?> · <?=e((string)$r['capacity'])?> seats · <?=e($r['room_status'])?></small></div><div class="actions"><button class="small-button room-edit" data-item="<?=e(json_encode(['room_id'=>$r['room_id'],'room_name'=>$r['room_name'],'location'=>$r['location'],'capacity'=>$r['capacity'],'description'=>$r['description'],'room_status'=>$r['room_status']]))?>">Edit</button><button class="small-button danger ajax-action" data-action="room_delete" data-room_id="<?=e((string)$r['room_id'])?>" data-confirm="Delete this room? This only works if no related bookings or blocks exist.">Delete</button></div></div><?php endforeach ?></section>
<section class="panel"><div class="panel-toolbar"><h2>Blocked time slots</h2><button class="small-button" id="addBlock">+ Add</button></div><?php foreach($blocks as $a): ?><div class="admin-list-row"><div><strong><?=e($a['room_name'])?> · <?=e($a['availability_date'])?></strong><small><?=e(substr($a['start_time'],0,5))?>–<?=e(substr($a['end_time'],0,5))?> · <?=e($a['availability_status'])?> · <?=e($a['reason'])?></small></div><div class="actions"><button class="small-button block-edit" data-item="<?=e(json_encode(['availability_id'=>$a['availability_id'],'room_id'=>$a['room_id'],'date'=>$a['availability_date'],'start'=>substr($a['start_time'],0,5),'end'=>substr($a['end_time'],0,5),'status'=>$a['availability_status'],'reason'=>$a['reason']]))?>">Edit</button><button class="small-button danger ajax-action" data-action="block_delete" data-availability_id="<?=e((string)$a['availability_id'])?>" data-confirm="Remove this blocked time?">Delete</button></div></div><?php endforeach ?><?php if(!$blocks): ?><div class="empty-state">No blocked periods.</div><?php endif ?></section></div>
<?php endif ?>
<footer class="footer">PeTARY Room Booking · KMK3393 Academic Prototype · Not an official university service</footer></main></div>
<!-- Student booking modal -->
<dialog class="modal" id="bookingDialog"><form id="bookingForm" class="modal-content"><div class="modal-heading"><div><span class="eyebrow muted">RESERVATION REQUEST</span><h2 id="bookingTitle">Book a room</h2></div><button type="button" class="close-modal" aria-label="Close">×</button></div><input type="hidden" name="action" id="bookingAction" value="booking_create"><input type="hidden" name="booking_id" id="bookingId"><input type="hidden" name="room_id" id="bookingRoom"><p class="selected-room" id="roomSelected"></p><div class="field"><label for="bookingDate">Booking date</label><input type="date" name="date" id="bookingDate" required min="<?=date('Y-m-d')?>"></div><div class="form-grid"><div class="field"><label for="startTime">Start time</label><input type="time" name="start" id="startTime" required></div><div class="field"><label for="endTime">End time</label><input type="time" name="end" id="endTime" required></div></div><div class="field"><label for="purpose">Booking purpose</label><textarea id="purpose" name="purpose" rows="3" placeholder="e.g. Group assignment discussion" required maxlength="200"></textarea></div><div class="availability-feedback" id="availabilityFeedback" aria-live="polite">Choose a date and time to check availability.</div><button class="button primary full" type="submit">Submit booking request →</button></form></dialog>
<!-- Admin room modal -->
<dialog class="modal" id="roomDialog"><form class="modal-content ajax-form"><div class="modal-heading"><h2>Room details</h2><button type="button" class="close-modal">×</button></div><input type="hidden" name="action" value="room_save"><input type="hidden" name="room_id"><div class="field"><label>Room name</label><input name="room_name" maxlength="50" required></div><div class="field"><label>Location</label><input name="location" maxlength="100" required></div><div class="form-grid"><div class="field"><label>Capacity</label><input name="capacity" type="number" min="1" required></div><div class="field"><label>Status</label><select name="room_status"><option>Active</option><option>Inactive</option></select></div></div><div class="field"><label>Description</label><textarea name="description" rows="3"></textarea></div><button class="button primary full">Save room</button></form></dialog>
<!-- Admin block modal -->
<dialog class="modal" id="blockDialog"><form class="modal-content ajax-form"><div class="modal-heading"><h2>Blocked period</h2><button type="button" class="close-modal">×</button></div><input type="hidden" name="action" value="block_save"><input type="hidden" name="availability_id"><div class="field"><label>Room</label><select name="room_id" required><?php foreach($rooms as $r): ?><option value="<?=e((string)$r['room_id'])?>"><?=e($r['room_name'])?></option><?php endforeach ?></select></div><div class="field"><label>Date</label><input name="date" type="date" min="<?=date('Y-m-d')?>" required></div><div class="form-grid"><div class="field"><label>From</label><input name="start" type="time" required></div><div class="field"><label>To</label><input name="end" type="time" required></div></div><div class="field"><label>Type</label><select name="status"><option>Blocked</option><option>Closed</option></select></div><div class="field"><label>Reason</label><input name="reason" maxlength="150" placeholder="e.g. Maintenance"></div><button class="button primary full">Save blocked period</button></form></dialog>
<?php else: ?>
<main class="auth-layout">
  <section class="auth-feature" style="background-image: linear-gradient(155deg, rgba(11, 61, 56, 0.86), rgba(13, 119, 108, 0.76)), url('<?=e($bgUrl)?>'); background-size: cover; background-position: center;">
    <a class="brand on-dark" href="<?=e(path('index.php?page=login'))?>">
      <img src="https://www.unimas.my/images/logo/UNIMAS-logo.png" alt="Logo UNIMAS" class="brand-logo">
      <span>PeTARY<span class="brand-sub">Room Booking</span></span>
    </a>
    <div class="auth-copy">
      <span class="eyebrow">SEEK KNOWLEDGE · SHAPE THE FUTURE</span>
      <h1>Knowledge is the <em>light of life.</em></h1>
      <p>“Whoever treads a path in search of knowledge, a path to success is made easy for them.” Make PeTARY discussion rooms your hub for collaborative learning and academic excellence.</p>

      <button type="button" class="auth-tile" style="width:100%;color:#fff;cursor:pointer;backdrop-filter:blur(6px);" onclick="document.getElementById('petaryGuideModal').showModal()">
        <span>▤</span>
        <div style="text-align:left; flex:1;">
          <strong>Booking Guide &amp; PeTARY Info ↗</strong>
          <small>Click here for room reservation steps &amp; library information</small>
        </div>
      </button>
    </div>
    <div class="auth-foot">UNIMAS STUDENT PROJECT · CENTRE FOR ACADEMIC INFORMATION SERVICES (PeTARY)</div>
  </section>

  <section class="auth-form-area"><div class="auth-card"><?php if($flash): ?><div class="toast <?=e($flash['kind'])?>"><?=e($flash['message'])?></div><?php endif ?>

<div class="role-tabs">
  <button type="button" class="role-tab <?= $page==='login'?'active':'' ?>" id="tabStudent" onclick="switchPortal('student')">Student</button>
  <button type="button" class="role-tab" id="tabAdmin" onclick="switchPortal('admin')">Admin</button>
</div>

<div id="loginSection" style="<?= $page==='register'?'display:none;':'' ?>">
  <span class="eyebrow muted" id="loginEyebrow">STUDENT PORTAL</span>
  <h2 id="loginHeading">Sign in to your account</h2>
  <p id="loginSubtext">Enter your personal student credentials to book discussion rooms.</p>
  <form action="<?=e(path('auth.php'))?>" method="post" id="loginForm" autocomplete="off">
    <input type="hidden" name="csrf" value="<?=e(csrf())?>">
    <input type="hidden" name="action" value="login">
    <input type="hidden" name="portal_role" id="portalRoleInput" value="student">
    <div class="field"><label>UNIMAS Email</label><input type="email" name="email" id="loginEmail" autocomplete="off" value="" placeholder="e.g., 85123@siswa.unimas.my" required></div>
    <div class="field"><label>Password</label><input type="password" name="password" id="loginPassword" autocomplete="new-password" value="" placeholder="Enter your password" required></div>
    <button class="button primary full" id="loginSubmitBtn">Login as Student →</button>
  </form>
  <p class="auth-switch" id="studentRegisterSwitch">New student? <a href="#" onclick="showRegister(); return false;">Create an account here</a></p>
</div>

<div id="registerSection" style="<?= $page==='register'?'':'display:none;' ?>">
  <span class="eyebrow muted">STUDENT REGISTRATION</span>
  <h2>Create student account</h2>
  <p>Fill in your student details below to register.</p>
  <form action="<?=e(path('auth.php'))?>" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?=e(csrf())?>">
    <input type="hidden" name="action" value="register">
    <div class="field"><label>Matric / Student ID</label><input name="student_id" autocomplete="off" placeholder="e.g., 85123" maxlength="20" required></div>
    <div class="field"><label>Full Name</label><input name="name" autocomplete="off" placeholder="Enter your full name" maxlength="100" required></div>
    <div class="field"><label>UNIMAS Email</label><input type="email" name="email" autocomplete="off" placeholder="e.g., 85123@siswa.unimas.my" required></div>
    <div class="field"><label>Password (min. 6 characters)</label><input type="password" name="password" autocomplete="new-password" placeholder="Create a password" minlength="6" required></div>
    <button class="button primary full">Register Account →</button>
  </form>
  <p class="auth-switch">Already have an account? <a href="#" onclick="switchPortal('student'); return false;">Login here</a></p>
</div>

</div></section></main>

<!-- Booking Guide & PeTARY Info Modal -->
<dialog class="modal" id="petaryGuideModal" style="max-width: 560px;">
  <div class="modal-content">
    <div class="modal-heading">
      <div>
        <span class="eyebrow muted">USER GUIDE &amp; LIBRARY INFO</span>
        <h2>PeTARY Discussion Rooms · UNIMAS</h2>
      </div>
      <button type="button" class="close-modal" onclick="document.getElementById('petaryGuideModal').close()" aria-label="Close">×</button>
    </div>

    <div style="font-size: 13px; color: #334155; line-height: 1.65;">
      <div style="background: #f0f9f7; border: 1px solid #cce7e2; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px;">
        <strong style="color: #0d776c; display: block; margin-bottom: 6px; font-size: 14px;">🏛️ About PeTARY UNIMAS</strong>
        The Centre for Academic Information Services (PeTARY) at Universiti Malaysia Sarawak provides comfortable, air-conditioned collaborative learning spaces equipped with whiteboards, campus Wi-Fi, and power outlets to support group discussions and student research.
      </div>

      <strong style="color: #13334e; display: block; margin-bottom: 8px; font-size: 14px;">📋 Step-by-Step Room Booking Guide:</strong>
      <ol style="margin: 0 0 16px 18px; padding: 0; display: grid; gap: 6px;">
        <li><strong>Register Student Account:</strong> Click <em>"Create an account here"</em> if you are a new user and enter your Matric ID and UNIMAS email.</li>
        <li><strong>Sign In to Portal:</strong> Log in using your personal student email and password under the <strong>Student</strong> tab.</li>
        <li><strong>Select Room &amp; Check Slot:</strong> Browse available rooms in <em>Explore Rooms</em>, then choose your date, start time, and end time to check real-time availability.</li>
        <li><strong>Submit Request &amp; Await Approval:</strong> Requests marked as <em>Pending</em> will be reviewed by PeTARY administrators, and an approval notification will be sent directly to your account.</li>
      </ol>

      <div style="background: #f8fafc; border-radius: 10px; padding: 12px 14px; font-size: 12px; color: #475569; border: 1px solid #e2e8f0;">
        <strong>🕒 Operating Hours &amp; Etiquette:</strong> Monday – Friday (8:00 AM – 10:00 PM) · Saturday &amp; Sunday (9:00 AM – 5:00 PM). Please keep the discussion room clean and arrange the chairs neatly after your session.
      </div>
    </div>

    <button type="button" class="button primary full" style="margin-top: 18px;" onclick="document.getElementById('petaryGuideModal').close()">Got It, Close Guide</button>
  </div>
</dialog>

<script>
function switchPortal(role) {
  document.getElementById('registerSection').style.display = 'none';
  document.getElementById('loginSection').style.display = 'block';

  const tabStudent = document.getElementById('tabStudent');
  const tabAdmin = document.getElementById('tabAdmin');
  const roleInput = document.getElementById('portalRoleInput');
  const eyebrow = document.getElementById('loginEyebrow');
  const heading = document.getElementById('loginHeading');
  const subtext = document.getElementById('loginSubtext');
  const emailInput = document.getElementById('loginEmail');
  const passwordInput = document.getElementById('loginPassword');
  const submitBtn = document.getElementById('loginSubmitBtn');
  const registerSwitch = document.getElementById('studentRegisterSwitch');

  roleInput.value = role;
  emailInput.value = '';
  passwordInput.value = '';

  if (role === 'admin') {
    tabAdmin.classList.add('active');
    tabStudent.classList.remove('active');
    eyebrow.textContent = 'ADMINISTRATOR ACCESS';
    heading.textContent = 'Admin Sign In';
    subtext.textContent = 'Authorized PeTARY staff login only.';
    emailInput.placeholder = 'Enter admin email';
    passwordInput.placeholder = 'Enter admin password';
    submitBtn.textContent = 'Login as Admin →';
    registerSwitch.style.display = 'none';
  } else {
    tabStudent.classList.add('active');
    tabAdmin.classList.remove('active');
    eyebrow.textContent = 'STUDENT PORTAL';
    heading.textContent = 'Sign in to PeTARY';
    subtext.textContent = 'Enter your personal student credentials to book discussion rooms.';
    emailInput.placeholder = 'e.g., 85123@siswa.unimas.my';
    passwordInput.placeholder = 'Enter your password';
    submitBtn.textContent = 'Login as Student →';
    registerSwitch.style.display = 'block';
  }
}

function showRegister() {
  document.getElementById('loginSection').style.display = 'none';
  document.getElementById('registerSection').style.display = 'block';
}
</script>
<?php endif ?>
<div class="live-alert" id="liveAlert" role="status" aria-live="polite"></div></body></html>




