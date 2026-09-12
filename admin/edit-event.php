<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

require_admin('login.php', '../index.php');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) redirect('events.php');

$load = $conn->prepare("SELECT e.*, v.name AS venue_name, v.location AS venue_location, v.price AS venue_price, v.capacity AS venue_capacity FROM events e LEFT JOIN venues v ON v.id=e.venue_id WHERE e.id=? LIMIT 1");
$load->bind_param('i', $id);
$load->execute();
$event = $load->get_result()->fetch_assoc();
$load->close();

if (!$event) {
    redirect('events.php?error=' . urlencode('Event not found.'));
}

$categories = $conn->query("SELECT id,name FROM event_categories ORDER BY name ASC");
$venues = $conn->query("SELECT id,name,location,price,capacity FROM venues WHERE status='Active' ORDER BY name ASC");
$message = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $message = 'Invalid form token. Please try again.';
        $type = 'error';
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $venueId = (int)($_POST['venue_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eventDate = trim($_POST['event_date'] ?? '');
        $eventTime = trim($_POST['event_time'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $status = $_POST['status'] ?? 'Active';
        $image = $event['image'] ?? null;
        $newImage = null;

        try {
            if ($categoryId <= 0 || $venueId <= 0 || $title === '' || $description === '' || $eventDate === '' || $eventTime === '' || $price < 0) {
                throw new RuntimeException('Please fill all required fields with valid values.');
            }

            $dateObject = DateTime::createFromFormat('Y-m-d', $eventDate);
            if (!$dateObject || $dateObject->format('Y-m-d') !== $eventDate) {
                throw new RuntimeException('Please enter a valid event date.');
            }

            if (!in_array($status, ['Active','Inactive','Cancelled'], true)) {
                $status = 'Active';
            }

            $venueStmt = $conn->prepare("SELECT id,name,location,price FROM venues WHERE id=? AND status='Active' LIMIT 1");
            $venueStmt->bind_param('i', $venueId);
            $venueStmt->execute();
            $venue = $venueStmt->get_result()->fetch_assoc();
            $venueStmt->close();
            if (!$venue) throw new RuntimeException('The selected venue is not available.');

            if ($price <= 0 && (float)$venue['price'] > 0) {
                $price = (float)$venue['price'];
            }

            $newImage = upload_image($_FILES['image'] ?? [], '../uploads/event-images/', 'event_');
            if ($newImage) $image = $newImage;

            $stmt = $conn->prepare("UPDATE events SET category_id=?, venue_id=?, title=?, description=?, venue=?, location=?, event_date=?, event_time=?, price=?, image=?, status=? WHERE id=?");
            if (!$stmt) throw new RuntimeException('Unable to prepare event update query.');

            $venueName = $venue['name'];
            $location = $venue['location'];
            $stmt->bind_param('iissssssdssi', $categoryId, $venueId, $title, $description, $venueName, $location, $eventDate, $eventTime, $price, $image, $status, $id);

            if (!$stmt->execute()) throw new RuntimeException('Unable to update event: ' . $stmt->error);
            $stmt->close();

            if ($newImage && !empty($event['image'])) {
                delete_uploaded_file($event['image'], '../uploads/event-images/');
            }

            redirect('events.php?msg=updated');
        } catch (Throwable $e) {
            if ($newImage) delete_uploaded_file($newImage, '../uploads/event-images/');
            $message = $e->getMessage();
            $type = 'error';
        }
    }
}

include '../includes/header.php';
?>
<section class="dashboard">
<div class="container">
    <h1>Edit Event</h1>
    <p>Update the event details and venue-based booking price.</p>

    <?php if ($message): ?><div class="<?= e($type) ?>"><?= e($message) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <?php if ($categories): while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)$event['category_id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="venue_id">Venue</label>
            <select id="venue_id" name="venue_id" required>
                <?php if ($venues): while ($venue = $venues->fetch_assoc()): ?>
                    <option value="<?= (int)$venue['id'] ?>"
                            data-location="<?= e($venue['location']) ?>"
                            data-price="<?= e($venue['price']) ?>"
                            data-capacity="<?= e($venue['capacity']) ?>"
                            <?= (int)$venue['id'] === (int)$event['venue_id'] ? 'selected' : '' ?>>
                        <?= e($venue['name']) ?> — <?= e($venue['location']) ?>
                    </option>
                <?php endwhile; endif; ?>
            </select>
            <small id="venue-help" class="form-help"></small>
        </div>

        <div class="form-group">
            <label for="title">Event Title</label>
            <input id="title" name="title" maxlength="150" value="<?= e($event['title']) ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required><?= e($event['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="location">Location</label>
            <input id="location" name="location" value="<?= e($event['location']) ?>" readonly required>
        </div>

        <div class="form-group">
            <label for="event_date">Event Date</label>
            <input type="date" id="event_date" name="event_date" value="<?= e($event['event_date']) ?>" required>
        </div>

        <div class="form-group">
            <label for="event_time">Event Time</label>
            <input type="time" id="event_time" name="event_time" value="<?= e($event['event_time']) ?>" required>
        </div>

        <div class="form-group">
            <label for="price">Base Venue Booking Price (Rs.)</label>
            <input type="number" id="price" name="price" min="0" step="0.01" value="<?= e($event['price']) ?>" required>
            <small class="form-help">Base venue charge, not a per-person ticket.</small>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['Active','Inactive','Cancelled'] as $s): ?>
                    <option value="<?= e($s) ?>" <?= $event['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (!empty($event['image']) && is_file(__DIR__ . '/../uploads/event-images/' . basename($event['image']))): ?>
            <div class="form-group">
                <label>Current Image</label>
                <img src="../uploads/event-images/<?= e(rawurlencode(basename($event['image']))) ?>" alt="Current event image" style="width:180px;height:120px;object-fit:cover;border-radius:8px;display:block;">
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="image">Change Image</label>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
        </div>

        <button class="btn btn-primary" type="submit">Update Event</button>
        <a href="events.php" class="btn btn-outline">Cancel</a>
    </form>
</div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const venue = document.getElementById('venue_id');
    const location = document.getElementById('location');
    const price = document.getElementById('price');
    const help = document.getElementById('venue-help');

    function syncVenue() {
        const option = venue.options[venue.selectedIndex];
        if (!option) return;
        location.value = option.dataset.location || '';
        const capacity = Number(option.dataset.capacity || 0);
        help.textContent = 'Capacity: ' + (capacity > 0 ? capacity.toLocaleString() + ' guests' : 'not set') + '. Venue price: Rs. ' + Number(option.dataset.price || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
    }
    venue.addEventListener('change', syncVenue);
    syncVenue();
});
</script>

<?php include '../includes/footer.php'; ?>
