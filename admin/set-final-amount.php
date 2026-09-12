<?php
require_once '../config.php';require_once '../includes/session.php';require_once '../includes/functions.php';require_once '../includes/db_connect.php';
if(!isLoggedIn()||!isAdmin()){header('Location: ../login.php');exit();}
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['csrf_token']??null)){header('Location: bookings.php?msg=error');exit();}
$id=(int)($_POST['id']??0);$amount=(float)($_POST['final_amount']??-1);if($id<=0||$amount<0){header('Location: bookings.php?msg=error');exit();}
$stmt=$conn->prepare("UPDATE bookings SET final_amount=?,total_amount=?,booking_status='Payment Required',payment_status='Pending' WHERE id=? AND booking_status='Pending' AND payment_status<>'Paid'");$stmt->bind_param('ddi',$amount,$amount,$id);$stmt->execute();$ok=$stmt->affected_rows===1;$stmt->close();header('Location: bookings.php?msg='.($ok?'final_set':'error'));exit();
