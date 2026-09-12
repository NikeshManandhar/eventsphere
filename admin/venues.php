<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_admin('login.php', '../index.php');

$message = '';
$editId = (int)($_GET['edit'] ?? 0);
$edit = null;

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT * FROM venues WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newImage = null;
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) throw new RuntimeException('Invalid security token.');

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $capacity = max(0, (int)($_POST['capacity'] ?? 0));
        $price = max(0, (float)($_POST['price'] ?? 0));
        $status = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

        if ($name === '' || mb_strlen($name) > 150 || $location === '' || mb_strlen($location) > 255) {
            throw new RuntimeException('Please enter a valid venue name and location.');
        }
        if ($capacity <= 0) throw new RuntimeException('Please enter the venue capacity.');
        if ($price <= 0) throw new RuntimeException('Please enter a venue booking price greater than Rs. 0.');

        $oldImage = null;
        if ($id > 0) {
            $oldStmt = $conn->prepare('SELECT image FROM venues WHERE id=? LIMIT 1');
            $oldStmt->bind_param('i', $id);
            $oldStmt->execute();
            $old = $oldStmt->get_result()->fetch_assoc();
            $oldStmt->close();
            if (!$old) throw new RuntimeException('Venue not found.');
            $oldImage = $old['image'] ?? null;
        }

        $image = $oldImage;
        $newImage = upload_image($_FILES['image'] ?? [], __DIR__ . '/../uploads/venue-images/', 'venue_');
        if ($newImage !== null) $image = $newImage;

        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE venues SET name=?,location=?,description=?,capacity=?,price=?,image=?,status=?,updated_at=NOW() WHERE id=?');
            $stmt->bind_param('sssidssi', $name, $location, $description, $capacity, $price, $image, $status, $id);
        } else {
            $stmt = $conn->prepare('INSERT INTO venues(name,location,description,capacity,price,image,status) VALUES(?,?,?,?,?,?,?)');
            $stmt->bind_param('sssidss', $name, $location, $description, $capacity, $price, $image, $status);
        }

        if (!$stmt->execute()) throw new RuntimeException('Unable to save venue: ' . $stmt->error);
        $stmt->close();

        if ($newImage !== null && $oldImage) delete_uploaded_file($oldImage, __DIR__ . '/../uploads/venue-images/');
        redirect('venues.php?msg=saved');
    } catch (Throwable $e) {
        if ($newImage) delete_uploaded_file($newImage, __DIR__ . '/../uploads/venue-images/');
        $message = $e->getMessage();
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $check = $conn->prepare('SELECT COUNT(*) AS total FROM events WHERE venue_id=?');
        $check->bind_param('i', $id);
        $check->execute();
        $eventCount = (int)$check->get_result()->fetch_assoc()['total'];
        $check->close();

        if ($eventCount > 0) {
            redirect('venues.php?error=' . urlencode('This venue cannot be deleted because events are assigned to it.'));
        }

        $stmt = $conn->prepare('SELECT image FROM venues WHERE id=? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $venue = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $stmt = $conn->prepare('DELETE FROM venues WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        if ($venue) delete_uploaded_file($venue['image'] ?? null, __DIR__ . '/../uploads/venue-images/');
    }
    redirect('venues.php?msg=deleted');
}

$result = $conn->query('SELECT * FROM venues ORDER BY id DESC');
include __DIR__ . '/../includes/header.php';
include 'navbar.php';
?>
<div class="dashboard-wrapper">
<section class="dashboard">
<div class="container">
    <div class="dashboard-header">
        <h1>Manage Venues</h1>
        <p>Manage venue information, guest capacity and base booking prices.</p>
    </div>

    <?php if ($message): ?><div class="error" role="alert"><?= e($message) ?></div><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><div class="error" role="alert"><?= e($_GET['error']) ?></div><?php endif; ?>
    <?php if (isset($_GET['msg'])): ?><div class="success">Venue action completed successfully.</div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="feature" style="margin-bottom:25px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="form-grid">
            <div class="form-group"><label>Venue Name</label><input name="name" required maxlength="150" placeholder="Venue name" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="form-group"><label>Location</label><input name="location" required maxlength="255" placeholder="Banepa, Kavrepalanchok" value="<?= e($edit['location'] ?? '') ?>"></div>
            <div class="form-group"><label>Guest Capacity</label><input type="number" name="capacity" min="1" required placeholder="e.g. 500" value="<?= e($edit['capacity'] ?? '') ?>"></div>
            <div class="form-group"><label>Base Booking Price (Rs.)</label><input type="number" name="price" min="0.01" step="0.01" required placeholder="e.g. 50000" value="<?= e($edit['price'] ?? '') ?>"></div>
            <div class="form-group"><label>Status</label><select name="status"><option value="Active" <?= ($edit['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= ($edit['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="form-group"><label>Venue Image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
            <div class="form-group" style="grid-column:1/-1"><label>Description</label><textarea name="description" maxlength="2000" placeholder="Describe the venue..."><?= e($edit['description'] ?? '') ?></textarea></div>
        </div>
        <button class="btn btn-primary" name="save" type="submit"><?= $edit ? 'Update Venue' : 'Add Venue' ?></button>
        <?php if ($edit): ?><a class="btn btn-outline" href="venues.php">Cancel</a><?php endif; ?>
    </form>

    <div class="dashboard-table-container" style="overflow-x:auto;">
    <table class="dashboard-table" style="min-width:950px;">
        <thead><tr><th>Image</th><th>Name</th><th>Location</th><th>Capacity</th><th>Base Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($venue = $result->fetch_assoc()): ?>
            <?php
            $image = '../assets/images/hero.png';
            $imageName = basename((string)($venue['image'] ?? ''));
            if ($imageName !== '' && is_file(__DIR__ . '/../uploads/venue-images/' . $imageName)) $image = '../uploads/venue-images/' . rawurlencode($imageName);
            ?>
            <tr>
                <td><img src="<?= e($image) ?>" alt="<?= e($venue['name']) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:8px"></td>
                <td><strong><?= e($venue['name']) ?></strong></td>
                <td><?= e($venue['location']) ?></td>
                <td><?= number_format((int)$venue['capacity']) ?> guests</td>
                <td>Rs. <?= number_format((float)$venue['price'], 2) ?> / event</td>
                <td><?= e($venue['status'] ?? 'Active') ?></td>
                <td style="white-space:nowrap;"><a class="btn btn-primary" href="venues.php?edit=<?= (int)$venue['id'] ?>">Edit</a> <a class="btn btn-danger" href="venues.php?delete=<?= (int)$venue['id'] ?>" onclick="return confirm('Delete this venue? Only venues without events can be deleted.')">Delete</a></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>
</section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
