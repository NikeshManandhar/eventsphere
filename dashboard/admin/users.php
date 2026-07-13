<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

// Require admin login
if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

if (!isAdmin()) {
    header("Location: ../user/index.php");
    exit();
}

// Delete User
if (isset($_GET['delete'])) {

    $deleteId = (int)$_GET['delete'];

    // Prevent deleting yourself
    if ($deleteId != $_SESSION['user_id']) {

        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $deleteId);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: users.php");
    exit();
}

// Search
$search = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

if ($search != "") {

    $stmt = $conn->prepare("
        SELECT *
        FROM users
        WHERE firstname LIKE ?
        OR lastname LIKE ?
        OR email LIKE ?
        ORDER BY id DESC
    ");

    $like = "%$search%";

    $stmt->bind_param("sss", $like, $like, $like);

} else {

    $stmt = $conn->prepare("
        SELECT *
        FROM users
        ORDER BY id DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Manage Users</h1>

<form method="GET" class="search-form">

<input
type="text"
name="search"
placeholder="Search users..."
value="<?= htmlspecialchars($search) ?>">

<button class="btn btn-primary">

Search

</button>

</form>

<table class="dashboard-table">

<thead>

<tr>

<th>Photo</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>Role</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php if($result->num_rows>0): ?>

<?php while($user=$result->fetch_assoc()): ?>

<tr>

<td>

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
style="
width:55px;
height:55px;
border-radius:50%;
object-fit:cover;
">

</td>

<td>

<?= htmlspecialchars($user['firstname']) ?>

<?= htmlspecialchars($user['lastname']) ?>

</td>

<td>

<?= htmlspecialchars($user['email']) ?>

</td>

<td>

<?= htmlspecialchars($user['phone']) ?>

</td>

<td>

<?php

if($user['role']=="admin"){

echo "<span class='badge success'>Admin</span>";

}else{

echo "<span class='badge warning'>User</span>";

}

?>

</td>

<td>

<?php if($user['id']!=$_SESSION['user_id']): ?>

<a
class="btn btn-danger"
onclick="return confirm('Delete this user?')"
href="users.php?delete=<?= $user['id'] ?>">

Delete

</a>

<?php else: ?>

-

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="6">

No users found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</section>

<?php
$stmt->close();
include '../../includes/footer.php';
?>