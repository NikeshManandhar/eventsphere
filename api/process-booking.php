<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
header('Content-Type: application/json');
$userId=(int)($_SESSION['user_id'] ?? 0);
$eventId=(int)($_POST['event_id'] ?? 0);
$quantity=max(1,(int)($_POST['quantity'] ?? 1));
if(!$userId||!$eventId){http_response_code(400);echo json_encode(['success'=>false,'message'=>'Invalid booking data.']);exit;}
try{
 $stmt=$conn->prepare("SELECT e.id,e.status,v.price AS venue_price FROM events e LEFT JOIN venues v ON v.id=e.venue_id WHERE e.id=? LIMIT 1"); $stmt->bind_param('i',$eventId); $stmt->execute(); $event=$stmt->get_result()->fetch_assoc(); $stmt->close();
 if(!$event||$event['status']!=='Active') throw new RuntimeException('Event unavailable.');
 $ref='BK'.date('YmdHis').random_int(100,999);
 $total=(float)($event['venue_price'] ?? 0);
 $status='Pending'; $method=null;
 $stmt=$conn->prepare('INSERT INTO bookings(booking_reference,user_id,event_id,quantity,total_amount,estimated_amount,payment_method,payment_status,booking_status) VALUES(?,?,?,?,?,?,?,?,?)');
 $stmt->bind_param('siiiddsss',$ref,$userId,$eventId,$quantity,$total,$total,$method,$status,$status); $stmt->execute(); $bookingId=$conn->insert_id; $stmt->close();
 echo json_encode(['success'=>true,'booking_id'=>$bookingId,'booking_reference'=>$ref,'total'=>$total]);
}catch(Throwable $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
