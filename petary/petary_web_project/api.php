<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
function out(bool $ok,string $message,array $other=[],int $status=200): never {http_response_code($status);echo json_encode(array_merge(['ok'=>$ok,'message'=>$message],$other),JSON_UNESCAPED_SLASHES);exit;}
try {
    $user=require_login();$uid=(int)$user['id'];$action=(string)($_POST['action']??$_GET['action']??'');$pdo=db();
    if ($_SERVER['REQUEST_METHOD']==='GET' && $action==='availability') {
        $room=(int)($_GET['room_id']??0);$date=(string)($_GET['date']??'');$start=(string)($_GET['start']??'');$end=(string)($_GET['end']??'');
        if (!$room || !valid_date_time($date,$start,$end)) out(false,'Choose a valid future date and time.',[],422);
        $r=fetch_one('SELECT room_status FROM room WHERE room_id=?',[$room]);
        if (!$r || $r['room_status']!=='Active') out(false,'Room is not available.',[],422);
        out(true,'Availability checked.',['available'=>!check_conflict($pdo,$room,$date,$start,$end)]);
    }
    if ($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Unsupported request.',[],405);
    validate_csrf();
    if ($action==='booking_create' || $action==='booking_reschedule') {
        if (is_admin()) out(false,'Use a student account to book rooms.',[],403);
        $bookingId=(int)($_POST['booking_id']??0);$roomId=(int)($_POST['room_id']??0);$day=(string)($_POST['date']??'');$start=(string)($_POST['start']??'');$end=(string)($_POST['end']??'');$purpose=trim((string)($_POST['purpose']??''));
        if (!$roomId || !valid_date_time($day,$start,$end) || mb_strlen($purpose)<3 || mb_strlen($purpose)>200) out(false,'Enter a room, a valid future date/time, and a purpose (3–200 characters).',[],422);
        $pdo->beginTransaction();
        try {
            // Serializes competing operations for this room, avoiding double bookings.
            $lock=$pdo->prepare('SELECT room_id,room_status FROM room WHERE room_id=? FOR UPDATE');$lock->execute([$roomId]);$room=$lock->fetch();
            if (!$room || $room['room_status']!=='Active') throw new RuntimeException('This room is inactive.');
            $old=null;
            if ($action==='booking_reschedule') {
                $s=$pdo->prepare('SELECT * FROM booking WHERE booking_id=? AND user_id=? FOR UPDATE');$s->execute([$bookingId,$uid]);$old=$s->fetch();
                if (!$old || $old['booking_status']!=='Pending') throw new RuntimeException('Only your own pending booking can be rescheduled.');
                if ((int)$old['room_id']!==$roomId) throw new RuntimeException('For rescheduling, keep the same room. Cancel and create a new booking to change rooms.');
            }
            if (check_conflict($pdo,$roomId,$day,$start,$end,$bookingId)) throw new RuntimeException('This time overlaps another booking or a blocked period.');
            if ($old) {
                $s=$pdo->prepare('UPDATE booking SET booking_date=?,start_time=?,end_time=?,booking_purpose=? WHERE booking_id=?');$s->execute([$day,$start,$end,$purpose,$bookingId]);
                add_log($pdo,$bookingId,$uid,'Rescheduled ('.$old['booking_date'].' '.$old['start_time'].'-'.$old['end_time'].' to '.$day.' '.$start.'-'.$end.')',$old['booking_status'],$old['booking_status']);
                add_note($pdo,$uid,$bookingId,'Your pending booking #'.$bookingId.' was rescheduled.','Rescheduled');
                $message='Booking rescheduled successfully.';
            } else {
                $s=$pdo->prepare('INSERT INTO booking (user_id,room_id,booking_date,start_time,end_time,booking_purpose) VALUES (?,?,?,?,?,?)');$s->execute([$uid,$roomId,$day,$start,$end,$purpose]);
                $bookingId=(int)$pdo->lastInsertId();add_log($pdo,$bookingId,$uid,'Created',null,'Pending');add_note($pdo,$uid,$bookingId,'Booking #'.$bookingId.' submitted. Waiting for admin approval.','Submitted');
                $message='Booking submitted for approval.';
            }
            $pdo->commit();out(true,$message,['booking_id'=>$bookingId]);
        } catch(Throwable $x) {$pdo->rollBack();throw $x;}
    }
    if ($action==='booking_cancel') {
        $id=(int)($_POST['booking_id']??0);$pdo->beginTransaction();
        try {
            // Lock the parent room first to match creation/approval operations.
            $b=fetch_one('SELECT room_id FROM booking WHERE booking_id=? AND user_id=?',[$id,$uid]);
            if (!$b) throw new RuntimeException('Booking not found.');
            $s=$pdo->prepare('SELECT room_id FROM room WHERE room_id=? FOR UPDATE');$s->execute([$b['room_id']]);$s->fetch();
            $s=$pdo->prepare('SELECT booking_status FROM booking WHERE booking_id=? AND user_id=? FOR UPDATE');$s->execute([$id,$uid]);$row=$s->fetch();
            if (!$row || !in_array($row['booking_status'],['Pending','Approved'],true)) throw new RuntimeException('This booking cannot be cancelled.');
            $s=$pdo->prepare("UPDATE booking SET booking_status='Cancelled' WHERE booking_id=?");$s->execute([$id]);
            add_log($pdo,$id,$uid,'Cancelled',$row['booking_status'],'Cancelled');add_note($pdo,$uid,$id,'Booking #'.$id.' was cancelled.','Cancelled');
            $pdo->commit();out(true,'Booking cancelled.');
        } catch(Throwable $x) {$pdo->rollBack();throw $x;}
    }
    if ($action==='notification_read') {
        $id=(int)($_POST['notification_id']??0);$s=$pdo->prepare('UPDATE notification SET is_read=1 WHERE notification_id=? AND user_id=?');$s->execute([$id,$uid]);out(true,'Marked as read.');
    }
    if (!is_admin()) out(false,'Administrator access required.',[],403);
    if ($action==='booking_decide') {
        $id=(int)($_POST['booking_id']??0);$decision=(string)($_POST['decision']??'');
        if (!in_array($decision,['Approved','Rejected'],true)) out(false,'Invalid decision.',[],422);
        $pdo->beginTransaction();
        try {
            $base=fetch_one('SELECT room_id FROM booking WHERE booking_id=?',[$id]);if (!$base) throw new RuntimeException('Booking not found.');
            $s=$pdo->prepare('SELECT room_id FROM room WHERE room_id=? FOR UPDATE');$s->execute([$base['room_id']]);$s->fetch();
            $s=$pdo->prepare('SELECT * FROM booking WHERE booking_id=? FOR UPDATE');$s->execute([$id]);$booking=$s->fetch();
            if ($booking['booking_status']!=='Pending') throw new RuntimeException('Only pending bookings can be decided.');
            if ($decision==='Approved' && check_conflict($pdo,(int)$booking['room_id'],$booking['booking_date'],substr($booking['start_time'],0,5),substr($booking['end_time'],0,5),$id)) throw new RuntimeException('This booking now conflicts with another booking or room closure.');
            $s=$pdo->prepare('UPDATE booking SET booking_status=? WHERE booking_id=?');$s->execute([$decision,$id]);
            add_log($pdo,$id,$uid,$decision,'Pending',$decision);add_note($pdo,(int)$booking['user_id'],$id,'Booking #'.$id.' has been '.$decision.'.',$decision);
            $pdo->commit();out(true,'Booking '.$decision.'.');
        } catch(Throwable $x) {$pdo->rollBack();throw $x;}
    }
    if ($action==='room_save') {
        $id=(int)($_POST['room_id']??0);$name=trim((string)($_POST['room_name']??''));$loc=trim((string)($_POST['location']??''));$capacity=(int)($_POST['capacity']??0);$desc=trim((string)($_POST['description']??''));$status=(string)($_POST['room_status']??'Active');
        if (!$name || mb_strlen($name)>50 || !$loc || mb_strlen($loc)>100 || $capacity<=0 || !in_array($status,['Active','Inactive'],true)) out(false,'Invalid room details.',[],422);
        if ($id) {$s=$pdo->prepare('UPDATE room SET room_name=?,location=?,capacity=?,description=?,room_status=? WHERE room_id=?');$s->execute([$name,$loc,$capacity,$desc,$status,$id]);}
        else {$s=$pdo->prepare('INSERT INTO room(room_name,location,capacity,description,room_status) VALUES(?,?,?,?,?)');$s->execute([$name,$loc,$capacity,$desc,$status]);}
        out(true,'Room saved.');
    }
    if ($action==='room_delete') {
        $id=(int)($_POST['room_id']??0);$s=$pdo->prepare('DELETE FROM room WHERE room_id=?');$s->execute([$id]);out(true,'Room removed.');
    }
    if ($action==='block_save') {
        $id=(int)($_POST['availability_id']??0);$room=(int)($_POST['room_id']??0);$day=(string)($_POST['date']??'');$start=(string)($_POST['start']??'');$end=(string)($_POST['end']??'');$status=(string)($_POST['status']??'Blocked');$reason=trim((string)($_POST['reason']??''));
        if (!$room || !valid_date_time($day,$start,$end) || !in_array($status,['Blocked','Closed'],true) || mb_strlen($reason)>150) out(false,'Invalid blocked time.',[],422);
        $pdo->beginTransaction();
        try {
            $s=$pdo->prepare('SELECT room_id FROM room WHERE room_id=? FOR UPDATE');$s->execute([$room]);if(!$s->fetch()) throw new RuntimeException('Room not found.');
            $s=$pdo->prepare('SELECT COUNT(*) FROM booking WHERE room_id=? AND booking_date=? AND booking_status IN (\'Pending\',\'Approved\') AND start_time < ? AND end_time > ?');$s->execute([$room,$day,$end,$start]);
            if ((int)$s->fetchColumn()>0) throw new RuntimeException('Existing bookings overlap this blocked interval. Handle the reservations first.');
            $s=$pdo->prepare('SELECT COUNT(*) FROM room_availability WHERE room_id=? AND availability_date=? AND start_time < ? AND end_time > ? AND availability_id <> ?');$s->execute([$room,$day,$end,$start,$id]);
            if ((int)$s->fetchColumn()>0) throw new RuntimeException('Blocked period overlaps another block.');
            if ($id) {$s=$pdo->prepare('UPDATE room_availability SET room_id=?,availability_date=?,start_time=?,end_time=?,availability_status=?,reason=? WHERE availability_id=?');$s->execute([$room,$day,$start,$end,$status,$reason,$id]);}
            else {$s=$pdo->prepare('INSERT INTO room_availability(room_id,availability_date,start_time,end_time,availability_status,reason) VALUES(?,?,?,?,?,?)');$s->execute([$room,$day,$start,$end,$status,$reason]);}
            $pdo->commit();out(true,'Blocked period saved.');
        } catch(Throwable $x) {$pdo->rollBack();throw $x;}
    }
    if ($action==='block_delete') {
        $id=(int)($_POST['availability_id']??0);$s=$pdo->prepare('DELETE FROM room_availability WHERE availability_id=?');$s->execute([$id]);out(true,'Blocked period removed.');
    }
    out(false,'Unknown action.',[],404);
} catch(RuntimeException $ex) {out(false,$ex->getMessage(),[],422);
} catch(PDOException $ex) {out(false,$ex->getCode()==='23000'?'Cannot save: duplicate or related records exist.':'A database error occurred. Check server logs.',[],422);
} catch(Throwable $ex) {error_log($ex->getMessage());out(false,'Unexpected server error.',[],500);}
