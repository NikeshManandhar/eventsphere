<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

// Require login
if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

// Admin only
if (!isAdmin()) {
    header("Location: ../user/index.php");
    exit();
}

$userId = $_SESSION['user_id'];

$message = "";
$type = "";

// Update Profile
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $firstname = trim($_POST['firstname']);
    $lastname  = trim($_POST['lastname']);
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);

    // Current image
    $stmt = $conn->prepare("SELECT profile_image FROM users WHERE id=?");
    $stmt->bind_param("i",$userId);
    $stmt->execute();
    $old = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $image = $old['profile_image'];

    // Upload new image
    if (!empty($_FILES['profile_image']['name'])) {

        $uploadDir = "../../uploads/profile-images/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir,0777,true);
        }

        $ext = strtolower(pathinfo($_FILES['profile_image']['name'],PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','webp'];

        if(in_array($ext,$allowed)){

            if(!empty($image) && file_exists($uploadDir.$image)){
                unlink($uploadDir.$image);
            }

            $image = time().'_'.basename($_FILES['profile_image']['name']);

            move_uploaded_file(
                $_FILES['profile_image']['tmp_name'],
                $uploadDir.$image
            );

        }
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET
        firstname=?,
        lastname=?,
        phone=?,
        address=?,
        profile_image=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "sssssi",
        $firstname,
        $lastname,
        $phone,
        $address,
        $image,
        $userId
    );

    if($stmt->execute()){

        $_SESSION['user_name']=$firstname." ".$lastname;

        $message="Profile updated successfully.";
        $type="success";

    }else{

        $message="Unable to update profile.";
        $type="error";

    }

    $stmt->close();
}

// Fetch Admin
$stmt = $conn->prepare("
SELECT
firstname,
lastname,
email,
phone,
address,
profile_image
FROM users
WHERE id=?
");

$stmt->bind_param("i",$userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Admin Profile</h1>

<?php if($message!=""): ?>

<div class="<?= $type ?>">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>

<form
method="POST"
enctype="multipart/form-data"
class="profile-card">

<div class="profile-image">

<?php

$image="../../assets/images/default-user.png";

if(
!empty($user['profile_image']) &&
file_exists("../../uploads/profile-images/".$user['profile_image'])
){
$image="../../uploads/profile-images/".$user['profile_image'];
}

?>

<img
src="<?= $image ?>"
id="previewImage"
style="width:170px;height:170px;border-radius:50%;object-fit:cover;">

<br><br>

<input
type="file"
name="profile_image"
id="profileImage"
accept="image/*">

</div>

<div class="form-group">

<label>First Name</label>

<input
type="text"
name="firstname"
value="<?= htmlspecialchars($user['firstname']) ?>"
required>

</div>

<div class="form-group">

<label>Last Name</label>

<input
type="text"
name="lastname"
value="<?= htmlspecialchars($user['lastname']) ?>"
required>

</div>

<div class="form-group">

<label>Email</label>

<input
type="email"
value="<?= htmlspecialchars($user['email']) ?>"
readonly>

</div>

<div class="form-group">

<label>Phone</label>

<input
type="text"
name="phone"
value="<?= htmlspecialchars($user['phone']) ?>">

</div>

<div class="form-group">

<label>Address</label>

<textarea
name="address"
rows="4"><?= htmlspecialchars($user['address']) ?></textarea>

</div>

<button
type="submit"
class="btn btn-primary">

Update Profile

</button>

</form>

</div>

</section>

<?php include '../../includes/footer.php'; ?>