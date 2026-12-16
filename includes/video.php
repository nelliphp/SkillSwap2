<?php
function video_booking(int $id,int $uid): array {
 $b=row(booking_query()." WHERE b.id=? AND b.status='confirmed' AND (b.student_id=? OR c.tutor_id=?) AND u.active=1 AND s.active=1",[$id,$uid,$uid]);
 if(!$b)fail('denied');
 $b['room_key']=hash('sha256',$b['course_id'].'|'.$b['lesson_date']);
 return $b;
}
function video_peers(array $b): array {
 return rows("SELECT m.peer,u.full_name,u.role FROM video_members m JOIN users u ON u.id=m.user_id WHERE m.room_key=? AND m.last_seen>=NOW()-INTERVAL 90 SECOND AND u.active=1 AND (u.id=? OR EXISTS(SELECT 1 FROM bookings b WHERE b.student_id=u.id AND b.course_id=? AND b.lesson_date=? AND b.status='confirmed')) ORDER BY m.peer",[$b['room_key'],$b['tutor_id'],$b['course_id'],$b['lesson_date']]);
}
