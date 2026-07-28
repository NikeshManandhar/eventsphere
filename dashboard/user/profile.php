<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

if (isAdmin()) {
    header("Location: ../admin/index.php");
    exit();
}

$userId = $_SESSION['user_id'];

$message = "";
$messageType = "";

// Update Profile
// Update Profile
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $firstname = trim($_POST['firstname']);
    $lastname  = trim($_POST['lastname']);
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);

    $stmt = $conn->prepare("
        UPDATE users
        SET
            firstname=?,
            lastname=?,
            phone=?,
            address=?
        WHERE id=?
    ");

}

// Fetch User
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

<?php include 'navbar.php'; ?>

<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container">

<div class="dashboard-header">
<h1>My Profile</h1>
</div>

<?php if($message!=""): ?>

<div class="<?= $messageType ?>">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>

<div class="profile-card">

<div class="profile-image">

<?php

$image = "../../assets/images/default-user.png";

if(
    !empty($user['profile_image']) &&
    file_exists("../../uploads/profile-images/".$user['profile_image'])
){
    $image="../../uploads/profile-images/".$user['profile_image'];
}

?>

<img
id="previewImage"
src="<?= $image ?>"
alt="Profile">

<br><br>

<input
type="file"
name="profile_image"
id="profileImage"
accept=".jpg,.jpeg,.png,.webp">

</div>
<form method="POST" enctype="multipart/form-data">

<div class="profile-image">

<?php

$image = "../../assets/images/default-user.png";

if(!empty($user['profile_image']) &&
file_exists("../../uploads/profile-images/".$user['profile_image'])){

    $image="../../uploads/profile-images/".$user['profile_image'];

}

?>

<img src="<?= $image ?>" id="previewImage">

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
name="address"><?= htmlspecialchars($user['address']) ?></textarea>

</div>

<button class="btn btn-primary">

Update Profile

</button>

</form>
</div>

</div>

</section>

</div>

<?php include '../../includes/footer.php'; ?>