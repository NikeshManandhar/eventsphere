<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

require_admin('login.php', '../index.php');

$message = '';
$type = '';

$categories = $conn->query("SELECT id, name FROM event_categories ORDER BY name ASC");
$venues = $conn->query("SELECT id, name, location, price, capacity FROM venues WHERE status='Active' ORDER BY name ASC");

if (!$categories || !$venues) {
    $message = 'Unable to load event categories or venues. Please check your database setup.';
    $type = 'error';
}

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
        $image = null;

        try {
            if ($categoryId <= 0 || $venueId <= 0 || $title === '' || $description === '' || $eventDate === '' || $eventTime === '' || $price < 0) {
                throw new RuntimeException('Please fill all required fields with valid values.');
            }

            $dateObject = DateTime::createFromFormat('Y-m-d', $eventDate);
            if (!$dateObject || $dateObject->format('Y-m-d') !== $eventDate) {
                throw new RuntimeException('Please enter a valid event date.');
            }
            if ($eventDate < date('Y-m-d')) {
                throw new RuntimeException('Event date cannot be in the past.');
            }

            if (!in_array($status, ['Active', 'Inactive', 'Cancelled'], true)) {
                $status = 'Active';
            }

            $venueStmt = $conn->prepare("SELECT id,name,location,price FROM venues WHERE id=? AND status='Active' LIMIT 1");
            $venueStmt->bind_param('i', $venueId);
            $venueStmt->execute();
            $venue = $venueStmt->get_result()->fetch_assoc();
            $venueStmt->close();

            if (!$venue) {
                throw new RuntimeException('The selected venue is not available.');
            }

            // If the admin leaves the price at zero, use the venue's configured base price.
            if ($price <= 0 && (float)$venue['price'] > 0) {
                $price = (float)$venue['price'];
            }

            $image = upload_image($_FILES['image'] ?? [], '../uploads/event-images/', 'event_');

            $stmt = $conn->prepare("INSERT INTO events (category_id, venue_id, title, description, venue, location, event_date, event_time, price, image, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            if (!$stmt) {
                throw new RuntimeException('Unable to prepare event creation query.');
            }

            $venueName = $venue['name'];
            $location = $venue['location'];

            // 11 fields: i, i, 6 strings, double, 2 strings.
            $stmt->bind_param('iissssssdss', $categoryId, $venueId, $title, $description, $venueName, $location, $eventDate, $eventTime, $price, $image, $status);

            if (!$stmt->execute()) {
                throw new RuntimeException('Unable to create event: ' . $stmt->error);
            }
            $stmt->close();

            redirect('events.php?msg=created');
        } catch (Throwable $e) {
            if ($image) {
                delete_uploaded_file($image, '../uploads/event-images/');
            }
            $message = $e->getMessage();
            $type = 'error';
        }
    }
}

include '../includes/header.php';
?>
<section class="dashboard">
<div class="container">
    <h1>Create Event</h1>
    <p>Create a venue-based event listing. The venue's price is used as the base booking price when no separate event price is entered.</p>

    <?php if ($message): ?><div class="<?= e($type) ?>"><?= e($message) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Select Category --</option>
                <?php if ($categories): while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= ((int)($_POST['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="venue_id">Venue</label>
            <select id="venue_id" name="venue_id" required>
                <option value="">-- Select Venue --</option>
                <?php if ($venues): while ($venue = $venues->fetch_assoc()): ?>
                    <option value="<?= (int)$venue['id'] ?>"
                            data-location="<?= e($venue['location']) ?>"
                            data-price="<?= e($venue['price']) ?>"
                            data-capacity="<?= e($venue['capacity']) ?>"
                            <?= ((int)($_POST['venue_id'] ?? 0) === (int)$venue['id']) ? 'selected' : '' ?>>
                        <?= e($venue['name']) ?> — <?= e($venue['location']) ?>
                    </option>
                <?php endwhile; endif; ?>
            </select>
            <small id="venue-help" class="form-help">Select a venue to load its base price and capacity.</small>
        </div>

        <div class="form-group">
            <label for="title">Event Title</label>
            <input type="text" id="title" name="title" maxlength="150" value="<?= e($_POST['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="<?= e($_POST['location'] ?? '') ?>" readonly required>
        </div>

        <div class="form-group">
            <label for="event_date">Event Date</label>
            <input type="date" id="event_date" name="event_date" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['event_date'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="event_time">Event Time</label>
            <input type="time" id="event_time" name="event_time" value="<?= e($_POST['event_time'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="price">Base Venue Booking Price (Rs.)</label>
            <input type="number" id="price" name="price" min="0" step="0.01" value="<?= e($_POST['price'] ?? '') ?>" required>
            <small class="form-help">This is the base venue charge for the booking, not a per-person ticket price.</small>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['Active','Inactive','Cancelled'] as $s): ?>
                    <option value="<?= e($s) ?>" <?= ($_POST['status'] ?? 'Active') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="image">Event Image</label>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
        </div>

        <button type="submit" class="btn btn-primary">Create Event</button>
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
        if (!option || !option.value) return;
        location.value = option.dataset.location || '';
        if (!price.value || Number(price.value) === 0) price.value = option.dataset.price || '';
        const capacity = option.dataset.capacity || '0';
        help.textContent = 'Venue capacity: ' + (Number(capacity) > 0 ? Number(capacity).toLocaleString() + ' guests' : 'not set') + '. Base price: Rs. ' + (Number(option.dataset.price || 0)).toLocaleString(undefined, {minimumFractionDigits: 2});
    }

    venue.addEventListener('change', syncVenue);
    syncVenue();
});
</script>

<?php include '../includes/footer.php'; ?>
