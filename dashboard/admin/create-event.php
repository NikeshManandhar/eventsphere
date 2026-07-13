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

$message = "";
$type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $venue = trim($_POST['venue']);
    $event_datetime = $_POST['event_datetime'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $total_seats = (int)$_POST['total_seats'];
    $available_seats = $total_seats;

    $image = "";

    // Upload Image
    if (!empty($_FILES['image']['name'])) {

        $uploadDir = "../../uploads/event-images/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','webp'];

        if (in_array($extension, $allowed)) {

            $image = time() . "_" . basename($_FILES['image']['name']);

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $uploadDir . $image
            );

        } else {

            $message = "Only JPG, JPEG, PNG and WEBP images are allowed.";
            $type = "error";

        }

    }

    if ($message == "") {

$stmt = $conn->prepare("
    INSERT INTO events (
        category_id,
        title,
        description,
        venue,
        event_datetime,
        price,
        total_seats,
        available_seats,
        image
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
   $stmt->bind_param(
    "issssdiis",
    $category_id,
    $title,
    $description,
    $venue,
    $event_datetime,
    $price,
    $total_seats,
    $available_seats,
    $image
);     if ($stmt->execute()) {

            header("Location: events.php");
            exit();

        } else {

            $message = "Unable to create event.";
            $type = "error";

        }

        $stmt->close();

    }

}

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Create Event</h1>

<p>Create a new event for users.</p>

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
        $categories = $conn->query("SELECT id, name FROM event_categories");

        while ($cat = $categories->fetch_assoc()):
        ?>

            <option value="<?= $cat['id']; ?>">
                <?= htmlspecialchars($cat['name']); ?>
            </option>

        <?php endwhile; ?>

    </select>
</div>

<div class="form-group">

<label>Event Title</label>

<input
type="text"
name="title"
required>

</div>

<div class="form-group">

<label>Description</label>

<textarea
name="description"
rows="5"
required></textarea>

</div>

<div class="form-group">

<label>Venue</label>

<input
type="text"
name="venue"
required>

</div>

<div class="form-group">

<label>Event Date & Time</label>

<input
type="datetime-local"
name="event_datetime"
required>

</div>

<div class="form-group">

<label>Price (Rs.)</label>

<input
type="number"
name="price"
min="0"
step="0.01"
required>

</div>

<div class="form-group">

<label>Total Seats</label>

<input
type="number"
name="total_seats"
min="1"
required>

</div>

<div class="form-group">

<label>Event Image</label>

<input
type="file"
name="image"
accept=".jpg,.jpeg,.png,.webp">

</div>

<div style="display:flex;gap:10px;">

<button
type="submit"
class="btn btn-primary">

Create Event

</button>

<a
href="events.php"
class="btn btn-outline">

Cancel

</a>

</div>

</form>

</div>

</section>

<?php include '../../includes/footer.php'; ?>