<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

// Admin access check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../pages/login.php");
    exit();
}

$uploadDir = "../../uploads/food-images/";

// Make sure the upload folder exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Delete food item
if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM food_items WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: food-menu-manager.php");
    exit();
}

// Add food item (tied to a specific event)
if (isset($_POST['add_food'])) {

    $event_id    = intval($_POST['event_id']);
    $item_name   = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price       = $_POST['price'];
    $category    = trim($_POST['category']);

    $image = "";

    if (!empty($_FILES['image']['name'])) {

        $image = time() . "_" . basename($_FILES['image']['name']);

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $uploadDir . $image
        );
    }

    $stmt = $conn->prepare(
        "INSERT INTO food_items
        (event_id, item_name, category, description, price, image)
        VALUES (?,?,?,?,?,?)"
    );

    $stmt->bind_param(
        "isssds",
        $event_id,
        $item_name,
        $category,
        $description,
        $price,
        $image
    );

    $stmt->execute();

    header("Location: food-menu-manager.php" . ($event_id ? "?event_id=$event_id" : ""));
    exit();
}

// Optional filter: show only items for one event
$filterEventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

if ($filterEventId) {
    $stmt = $conn->prepare("
        SELECT f.*, e.title AS event_title
        FROM food_items f
        JOIN events e ON e.id = f.event_id
        WHERE f.event_id = ?
        ORDER BY f.category, f.item_name
    ");
    $stmt->bind_param("i", $filterEventId);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT f.*, e.title AS event_title
        FROM food_items f
        JOIN events e ON e.id = f.event_id
        ORDER BY e.title, f.category, f.item_name
    ");
}

$events = $conn->query("SELECT id, title FROM events ORDER BY title");
?>

<!DOCTYPE html>
<html>
<head>
<title>Food Menu Management | EventSphere</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.container{ width:90%; margin:40px auto; }
.form-box, .table-box{ background:white; padding:25px; margin-bottom:30px; border-radius:10px; }
input, textarea, select{ width:100%; padding:10px; margin:10px 0; }
button{ background:#2563eb; color:white; border:none; padding:10px 20px; cursor:pointer; }
table{ width:100%; border-collapse:collapse; }
th, td{ padding:12px; border-bottom:1px solid #ddd; }
img{ width:80px; height:60px; object-fit:cover; }
.delete{ color:red; }
</style>
</head>
<body>

<div class="container">

<h1>Food Menu Management</h1>

<div class="form-box">
<h2>Add Food Item to an Event</h2>

<form method="POST" enctype="multipart/form-data">

<label>Event</label>
<select name="event_id" required>
<option value="">-- Select Event --</option>
<?php
$events->data_seek(0);
while ($e = $events->fetch_assoc()) { ?>
    <option value="<?= $e['id'] ?>" <?= $filterEventId == $e['id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($e['title']) ?>
    </option>
<?php } ?>
</select>

<input type="text" name="item_name" placeholder="Food Item Name" required>

<textarea name="description" placeholder="Food Description"></textarea>

<input type="number" step="0.01" name="price" placeholder="Price" required>

<select name="category">
<option value="Appetizers">Appetizers</option>
<option value="Main Course">Main Course</option>
<option value="Desserts">Desserts</option>
<option value="Drinks">Drinks</option>
</select>

<input type="file" name="image" accept="image/*">

<button name="add_food">Add Food Item</button>

</form>
</div>

<div class="table-box">

<h2>
<?php if ($filterEventId && $result->num_rows > 0): ?>
    Menu for: <?= htmlspecialchars($result->num_rows ? '' : '') ?>
<?php endif; ?>
Existing Food Items
</h2>

<p>
Filter by event:
<a href="food-menu-manager.php">All</a> |
<?php
$events->data_seek(0);
while ($e = $events->fetch_assoc()) { ?>
    <a href="?event_id=<?= $e['id'] ?>"><?= htmlspecialchars($e['title']) ?></a>
<?php echo " | "; } ?>
</p>

<table>
<tr>
<th>Image</th>
<th>Event</th>
<th>Item Name</th>
<th>Category</th>
<th>Price</th>
<th>Action</th>
</tr>

<?php while ($food = $result->fetch_assoc()) { ?>
<tr>
<td>
<?php if ($food['image']) { ?>
<img src="<?= $uploadDir . htmlspecialchars($food['image']) ?>">
<?php } ?>
</td>
<td><?= htmlspecialchars($food['event_title']) ?></td>
<td><?= htmlspecialchars($food['item_name']) ?></td>
<td><?= htmlspecialchars($food['category']) ?></td>
<td>Rs. <?= number_format($food['price'], 2) ?></td>
<td>
<a class="delete" href="?delete=<?= $food['id'] ?>&event_id=<?= $filterEventId ?>"
   onclick="return confirm('Delete this food item?')">Delete</a>
</td>
</tr>
<?php } ?>

</table>

</div>

</div>

</body>
</html>