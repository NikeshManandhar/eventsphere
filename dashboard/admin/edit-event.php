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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: events.php");
    exit();
}

$id = (int)$_GET['id'];

// Fetch Event
$stmt = $conn->prepare("SELECT * FROM events WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    die("Event not found.");
}

$message = "";
$type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

 $category_id = (int)$_POST['category_id'];
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$venue = trim($_POST['venue']);
$location = trim($_POST['location']);
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'];
$price = (float)$_POST['price'];
$capacity = (int)$_POST['capacity'];
    $image = $event['image'];

    // Upload new image
    if (!empty($_FILES['image']['name'])) {

        $uploadDir = "../../uploads/event-images/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','webp'];

        if (in_array($ext, $allowed)) {

            if (!empty($image) && file_exists($uploadDir . $image)) {
                unlink($uploadDir . $image);
            }

            $image = time() . "_" . basename($_FILES['image']['name']);

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $uploadDir . $image
            );

        }
    }
    $stmt = $conn->prepare("
    \UPDATE events
SET
category_id=?,
title=?,
description=?,
venue=?,
location=?,
event_date=?,
event_time=?,
price=?,
capacity=?,
image=?
WHERE id=?
");
    $stmt->bind_param(
"issssssdisi",
$category_id,
$title,
$description,
$venue,
$location,
$event_date,
$event_time,
$price,
$capacity,
$image,
$id
);
    if ($stmt->execute()) {

        header("Location: events.php");
        exit();

    } else {

        $message = "Unable to update event.";
        $type = "error";
    }

    $stmt->close();
}

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Edit Event</h1>

<?php if($message!=""): ?>

<div class="<?= $type ?>">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="form-card">

<div class="form-group">

<label>Category</label>

<select name="category_id" required>

<?php
$categories = $conn->query("SELECT * FROM event_categories");

while($cat = $categories->fetch_assoc()):
?>

<option
value="<?= $cat['id'] ?>"
<?= $cat['id']==$event['category_id'] ? 'selected' : '' ?>>

<?= htmlspecialchars($cat['name']) ?>

</option>

<?php endwhile; ?>

</select>

</div>

<div class="form-group">

<label>Event Title</label>

<input
type="text"
name="title"
value="<?= htmlspecialchars($event['title']) ?>"
required>

</div>

<div class="form-group">

<label>Description</label>

<textarea
name="description"
rows="5"
required><?= htmlspecialchars($event['description']) ?></textarea>

</div>

<div class="form-group">

<label>Venue</label>

<input
type="text"
name="venue"
value="<?= htmlspecialchars($event['venue']) ?>"
required>

</div>

<div class="form-group">
<div class="form-group">

<label>Location</label>

<input
type="text"
name="location"
value="<?= htmlspecialchars($event['location']) ?>"
required>

</div>

<div class="form-group">

<label>Event Date</label>

<input
type="date"
name="event_date"
value="<?= $event['event_date'] ?>"
required>

</div>

<div class="form-group">

<label>Event Time</label>

<input
type="time"
name="event_time"
value="<?= $event['event_time'] ?>"
required>

</div>
</div>

<div class="form-group">

<label>Price</label>

<input
type="number"
name="price"
step="0.01"
value="<?= $event['price'] ?>"
required>

</div>

<div class="form-group">

<label>Capacity</label>

<input
type="number"
name="capacity"
value="<?= $event['capacity'] ?>"
required>

</div>

<div class="form-group">

<label>Current Image</label>

<br>

<?php
$image = "../../assets/images/default-event.jpg";

if (!empty($event['image']) &&
    file_exists("../../uploads/event-images/".$event['image'])) {

    $image = "../../uploads/event-images/".$event['image'];
}
?>

<img
src="<?= $image ?>"
style="width:180px;border-radius:8px;">

</div>

<div class="form-group">

<label>Change Image</label>

<input
type="file"
name="image"
accept=".jpg,.jpeg,.png,.webp">

</div>

<button
class="btn btn-primary"
type="submit">

Update Event

</button>

<a
href="events.php"
class="btn btn-outline">

Cancel

</a>

</form>

</div>

</section>

<?php include '../../includes/footer.php'; ?>