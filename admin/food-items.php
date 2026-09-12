<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_admin('login.php', '../index.php');

$uploadDir = '../uploads/food-images/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$editId = (int)($_GET['edit'] ?? 0);
$editFood = null;
$message = '';

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT f.*, v.name AS venue, e.title AS event_title FROM food_items f LEFT JOIN venues v ON v.id=f.venue_id INNER JOIN events e ON e.id=f.event_id WHERE f.id=?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editFood = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token.');
        redirect('food-items.php');
    }

    $id = (int)$_POST['delete'];
    $stmt = $conn->prepare('SELECT image FROM food_items WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $food = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM food_items WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    if ($food) delete_uploaded_file($food['image'] ?? null, $uploadDir);
    redirect('food-items.php?msg=deleted');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_food'])) {
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Invalid form token.');
        }

        $id = (int)($_POST['id'] ?? 0);
        $venue = trim($_POST['venue'] ?? '');
        $eventId = (int)($_POST['event_id'] ?? 0);
        $venueId = (int)($_POST['venue_id'] ?? 0);
        $name = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? 'Main Course');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $available = isset($_POST['is_available']) ? 1 : 0;

        if ($venue === '' || $venueId <= 0 || $eventId <= 0 || $name === '' || $price < 0) {
            throw new RuntimeException('Please select a venue and event, then enter a valid food name and price.');
        }

        // Security/business rule: the selected event MUST belong to the selected venue.
        $check = $conn->prepare("SELECT id FROM events WHERE id=? AND venue=? AND venue_id=? LIMIT 1");
        $check->bind_param('isi', $eventId, $venue, $venueId);
        $check->execute();
        $validEvent = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$validEvent) {
            throw new RuntimeException('The selected event does not belong to the selected venue.');
        }

        $image = $editFood['image'] ?? null;
        $newImage = upload_image($_FILES['image'] ?? [], $uploadDir, 'food_');
        if ($newImage) $image = $newImage;

        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE food_items SET event_id=?, venue_id=?, item_name=?, category=?, description=?, price=?, image=?, is_available=? WHERE id=?');
            $stmt->bind_param('iisssdsii', $eventId, $venueId, $name, $category, $description, $price, $image, $available, $id);
            $stmt->execute();
            $stmt->close();
            if ($newImage && !empty($editFood['image'])) delete_uploaded_file($editFood['image'], $uploadDir);
        } else {
            $stmt = $conn->prepare('INSERT INTO food_items(event_id,venue_id,item_name,category,description,price,image,is_available) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->bind_param('iisssdsi', $eventId, $venueId, $name, $category, $description, $price, $image, $available);
            $stmt->execute();
            $stmt->close();
        }

        redirect('food-items.php?venue=' . urlencode($venue) . '&event_id=' . $eventId . '&msg=saved');
    } catch (Throwable $e) {
        $message = $e->getMessage();
    }
}

// Existing venues are derived from the event records so this works with the current database.
$venues = [];
$venueResult = $conn->query("SELECT id,name FROM venues WHERE status='Active' ORDER BY name ASC");
if ($venueResult) {
    while ($row = $venueResult->fetch_assoc()) $venues[] = ['id'=>(int)$row['id'],'name'=>$row['name']];
}

$selectedVenue = trim($_GET['venue'] ?? ($editFood['venue'] ?? ''));
$selectedVenueId = (int)($_GET['venue_id'] ?? ($editFood['venue_id'] ?? 0));
$selectedEventId = (int)($_GET['event_id'] ?? ($editFood['event_id'] ?? 0));

// Events for the initial dropdown. JavaScript replaces these when venue changes.
$events = [];
if ($selectedVenue !== '') {
    $stmt = $conn->prepare("SELECT id,title,event_date FROM events WHERE venue=? ORDER BY event_date DESC,title ASC");
    $stmt->bind_param('s', $selectedVenue);
    $stmt->execute();
    $eventResult = $stmt->get_result();
    while ($row = $eventResult->fetch_assoc()) $events[] = $row;
    $stmt->close();
}

$filterVenue = trim($_GET['filter_venue'] ?? '');
$filterEventId = (int)($_GET['filter_event_id'] ?? 0);

$sql = "SELECT f.*, e.title AS event_title, e.venue AS venue_name, e.event_date
        FROM food_items f
        INNER JOIN events e ON e.id=f.event_id
        WHERE 1=1";
$params = [];
$types = '';
if ($filterVenue !== '') {
    $sql .= " AND e.venue=?";
    $params[] = $filterVenue;
    $types .= 's';
}
if ($filterEventId > 0) {
    $sql .= " AND e.id=?";
    $params[] = $filterEventId;
    $types .= 'i';
}
$sql .= " ORDER BY e.event_date DESC, e.title, f.category, f.item_name";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>
<section class="dashboard">
    <div class="container">
        <h1>Food Menu Management</h1>
        <p>Assign food to a specific <strong>venue</strong>. Each venue has its own food menu; the event is kept as the internal booking anchor.</p>

        <?php if ($message): ?><div class="error"><?= e($message) ?></div><?php endif; ?>

        <div class="form-card food-manager-card">
            <h2><?= $editFood ? 'Edit Food Item' : 'Add Food Item' ?></h2>

            <form method="POST" enctype="multipart/form-data" id="food-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e($editFood['id'] ?? 0) ?>">
                <input type="hidden" name="save_food" value="1">

                <div class="form-group">
                    <label for="food-venue">1. Venue</label>
                    <select name="venue" id="food-venue" required>
                        <option value="">-- Select Venue --</option>
                        <?php foreach ($venues as $venueName): ?>
                            <option value="<?= e($venueName['name']) ?>" <?= $selectedVenue === $venueName['name'] ? 'selected' : '' ?> data-venue-id="<?= (int)$venueName['id'] ?>"><?= e($venueName['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="venue_id" id="food-venue-id" value="<?= (int)$selectedVenueId ?>">
                    <small class="form-help">Choose the venue first. Only events belonging to this venue will appear below.</small>
                </div>

                <div class="form-group">
                    <label for="food-event">2. Event</label>
                    <select name="event_id" id="food-event" required <?= $selectedVenue === '' ? 'disabled' : '' ?> data-selected-event="<?= (int)$selectedEventId ?>">
                        <option value="">-- Select Event --</option>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= (int)$ev['id'] ?>" <?= $selectedEventId === (int)$ev['id'] ? 'selected' : '' ?>>
                                <?= e($ev['title']) ?><?= !empty($ev['event_date']) ? ' — ' . e(date('d M Y', strtotime($ev['event_date']))) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-help" id="event-help">Select a venue to load its events.</small>
                </div>

                <div class="form-group">
                    <label for="item-name">3. Food Item</label>
                    <input id="item-name" name="item_name" maxlength="150" value="<?= e($editFood['item_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="food-category">Category</label>
                    <select id="food-category" name="category" required>
                        <?php
                        $categories = ['Starter','Main Course','Snacks','Traditional','Dessert','Drinks'];
                        $currentCategory = $editFood['category'] ?? 'Main Course';
                        foreach ($categories as $cat):
                        ?>
                            <option value="<?= e($cat) ?>" <?= $currentCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="food-description">Description</label>
                    <textarea id="food-description" name="description" rows="4" maxlength="1000"><?= e($editFood['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="food-price">Price (Rs.)</label>
                    <input id="food-price" type="number" name="price" min="0" step="0.01" value="<?= e($editFood['price'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="food-image">Image</label>
                    <input id="food-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <?php if (!empty($editFood['image'])): ?><p class="form-help">Current: <?= e($editFood['image']) ?></p><?php endif; ?>
                </div>

                <label class="checkbox-row">
                    <input type="checkbox" name="is_available" value="1" <?= ($editFood === null || !empty($editFood['is_available'])) ? 'checked' : '' ?>>
                    Available to users
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"> <?= $editFood ? 'Update Food' : 'Add Food' ?> </button>
                    <?php if ($editFood): ?><a href="food-items.php" class="btn btn-outline">Cancel Edit</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="form-card">
            <h2>Existing Food Items</h2>
            <form method="GET" class="food-filter-form" id="food-filter-form">
                <div class="form-group">
                    <label for="filter-venue">Filter by Venue</label>
                    <select name="filter_venue" id="filter-venue">
                        <option value="">All Venues</option>
                        <?php foreach ($venues as $venueName): ?>
                            <option value="<?= e($venueName['name']) ?>" <?= $filterVenue === $venueName['name'] ? 'selected' : '' ?>><?= e($venueName['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="filter-event">Filter by Event</label>
                    <select name="filter_event_id" id="filter-event" data-selected-event="<?= $filterEventId ?>">
                        <option value="">All Events</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline" href="food-items.php">Reset</a>
            </form>

            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead><tr><th>Image</th><th>Venue</th><th>Event</th><th>Food</th><th>Category</th><th>Price</th><th>Availability</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while ($food = $result->fetch_assoc()):
                        $img = '../assets/images/hero.png';
                        if (!empty($food['image']) && is_file($uploadDir . $food['image'])) $img = $uploadDir . $food['image'];
                    ?>
                        <tr>
                            <td><img src="<?= e($img) ?>" alt="<?= e($food['item_name']) ?>" class="food-table-image"></td>
                            <td><?= e($food['venue_name']) ?></td>
                            <td><?= e($food['event_title']) ?></td>
                            <td><?= e($food['item_name']) ?></td>
                            <td><?= e($food['category']) ?></td>
                            <td>Rs. <?= number_format((float)$food['price'], 2) ?></td>
                            <td><?= !empty($food['is_available']) ? 'Available' : 'Hidden' ?></td>
                            <td>
                                <a class="btn btn-primary btn-small" href="?edit=<?= (int)$food['id'] ?>">Edit</a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this food item?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="delete" value="<?= (int)$food['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($result->num_rows === 0): ?><tr><td colspan="8">No food items found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script src="../assets/js/admin-food-menu.js"></script>
<?php $stmt->close(); include '../includes/footer.php'; ?>
