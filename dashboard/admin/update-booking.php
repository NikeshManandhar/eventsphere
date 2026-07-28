<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/db_connect.php';

if(!isLoggedIn() || !isAdmin()){
    header("Location: ../../pages/login.php");
    exit();
}

$id = (int)$_GET['id'];
$status = $_GET['status'];

$allowed = ['Confirmed','Cancelled'];

if(!in_array($status,$allowed)){
    die("Invalid Status");
}

$stmt = $conn->prepare("
UPDATE bookings
SET booking_status=?
WHERE id=?
");

$stmt->bind_param("si",$status,$id);
$stmt->execute();

header("Location: bookings.php");
exit();