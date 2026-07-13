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

// Delete Event
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: events.php");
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
        FROM events
        WHERE title LIKE ?
        OR venue LIKE ?
        ORDER BY event_datetime DESC
    ");

    $like = "%$search%";

    $stmt->bind_param("ss", $like, $like);

} else {

    $stmt = $conn->prepare("
        SELECT *
        FROM events
        ORDER BY event_datetime DESC
    ");
}

$stmt->execute();

$result = $stmt->get_result();

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">

<h1>Manage Events</h1>

<a href="create-event.php" class="btn btn-primary">Create Event</a>
</div>

<form method="GET" class="search-form">

<input
type="text"
name="search"
placeholder="Search event..."
value="<?= htmlspecialchars($search) ?>">

<button class="btn btn-primary">

Search

</button>

</form>

<table class="dashboard-table">

<thead>

<tr>

<th>Image</th>
<th>Title</th>
<th>Venue</th>
<th>Date</th>
<th>Price</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php if($result->num_rows>0): ?>

<?php while($event=$result->fetch_assoc()): ?>

<tr>

<td>

<?php

$image="../../assets/images/default-event.jpg";

if(
!empty($event['image']) &&
file_exists("../../uploads/event-images/".$event['image'])
){
$image="../../uploads/event-images/".$event['image'];
}

?>

<img
src="<?= $image ?>"
style="
width:80px;
height:60px;
object-fit:cover;
border-radius:8px;
">

</td>

<td>

<?= htmlspecialchars($event['title']) ?>

</td>

<td>

<?= htmlspecialchars($event['venue']) ?>

</td>

<td>

<?= date("d M Y",strtotime($event['event_datetime'])) ?>

</td>

<td>

Rs. <?= number_format($event['price']) ?>

</td>

<td>

<a
href="edit-event.php?id=<?= $event['id'] ?>"
class="btn btn-primary">

Edit

</a>
<a
href="delete-event.php?id=<?= $event['id'] ?>"
class="btn btn-danger"
onclick="return confirm('Are you sure you want to delete this event?');">

Delete

</a>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="6">

No events found.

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