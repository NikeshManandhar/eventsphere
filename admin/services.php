<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_admin('login.php', '../index.php');

$message = '';
$editId = (int)($_GET['edit'] ?? 0);
$editService = null;

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT s.*, e.title AS event_title, e.venue FROM event_services s INNER JOIN events e ON e.id=s.event_id WHERE s.id=?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editService = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) throw new RuntimeException('Invalid security token.');

        if (isset($_POST['delete'])) {
            $id = (int)$_POST['delete'];
            $stmt = $conn->prepare('DELETE FROM event_services WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            redirect('services.php?msg=deleted');
        }

        if (isset($_POST['save_service'])) {
            $id = (int)($_POST['id'] ?? 0);
            $venue = trim($_POST['venue'] ?? '');
            $eventId = (int)($_POST['event_id'] ?? 0);
            $type = trim($_POST['service_type'] ?? '');
            $name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = (float)($_POST['price'] ?? 0);
            $unit = trim($_POST['pricing_unit'] ?? 'per event');
            $icon = trim($_POST['icon'] ?? 'fas fa-star');
            $available = isset($_POST['is_available']) ? 1 : 0;

            $allowedTypes = ['Decoration','Music & Sound','Photography'];
            if ($venue === '' || $eventId <= 0 || !in_array($type, $allowedTypes, true) || $name === '' || $price < 0 || $unit === '') {
                throw new RuntimeException('Select a venue and event and enter valid service details.');
            }

            $check = $conn->prepare('SELECT id FROM events WHERE id=? AND venue=? LIMIT 1');
            $check->bind_param('is', $eventId, $venue);
            $check->execute();
            $validEvent = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$validEvent) throw new RuntimeException('The selected event does not belong to the selected venue.');

            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE event_services SET event_id=?, service_type=?, service_name=?, description=?, price=?, pricing_unit=?, icon=?, is_available=? WHERE id=?');
                $stmt->bind_param('isssdssii', $eventId, $type, $name, $description, $price, $unit, $icon, $available, $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO event_services(event_id,service_type,service_name,description,price,pricing_unit,icon,is_available) VALUES(?,?,?,?,?,?,?,?)');
                $stmt->bind_param('isssdssi', $eventId, $type, $name, $description, $price, $unit, $icon, $available);
            }
            $stmt->execute();
            $stmt->close();
            redirect('services.php?venue=' . urlencode($venue) . '&event_id=' . $eventId . '&msg=saved');
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
    }
}

$venues = [];
$r = $conn->query("SELECT DISTINCT venue FROM events WHERE venue<>'' ORDER BY venue");
if ($r) while ($row = $r->fetch_assoc()) $venues[] = $row['venue'];

$selectedVenue = trim($_GET['venue'] ?? ($editService['venue'] ?? ''));
$selectedEventId = (int)($_GET['event_id'] ?? ($editService['event_id'] ?? 0));
$events = [];
if ($selectedVenue !== '') {
    $stmt = $conn->prepare('SELECT id,title,event_date FROM events WHERE venue=? ORDER BY event_date DESC,title');
    $stmt->bind_param('s', $selectedVenue);
    $stmt->execute();
    $rr = $stmt->get_result();
    while ($row = $rr->fetch_assoc()) $events[] = $row;
    $stmt->close();
}

$filterVenue = trim($_GET['filter_venue'] ?? '');
$filterEventId = (int)($_GET['filter_event_id'] ?? 0);
$sql = "SELECT s.*, e.title AS event_title, e.venue, e.event_date FROM event_services s INNER JOIN events e ON e.id=s.event_id WHERE 1=1";
$params=[]; $types='';
if ($filterVenue !== '') { $sql .= ' AND e.venue=?'; $params[]=$filterVenue; $types.='s'; }
if ($filterEventId > 0) { $sql .= ' AND e.id=?'; $params[]=$filterEventId; $types.='i'; }
$sql .= " ORDER BY e.event_date DESC, e.title, FIELD(s.service_type,'Decoration','Music & Sound','Photography'), s.price";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>
<section class="dashboard">
<div class="container">
    <h1>Event Services Management</h1>
    <p>Assign <strong>Decoration, Music &amp; Sound, and Photography</strong> to a specific <strong>venue → event</strong>. Users only see services assigned to the event they choose.</p>
    <?php if ($message): ?><div class="error"><?= e($message) ?></div><?php endif; ?>

    <div class="form-card food-manager-card">
        <h2><?= $editService ? 'Edit Event Service' : 'Add Event Service' ?></h2>
        <form method="POST" id="service-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)($editService['id'] ?? 0) ?>">
            <input type="hidden" name="save_service" value="1">

            <div class="form-group">
                <label for="service-venue">1. Venue</label>
                <select name="venue" id="service-venue" required>
                    <option value="">-- Select Venue --</option>
                    <?php foreach ($venues as $v): ?><option value="<?= e($v) ?>" <?= $selectedVenue === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="service-event">2. Event</label>
                <select name="event_id" id="service-event" required <?= $selectedVenue === '' ? 'disabled' : '' ?> data-selected-event="<?= $selectedEventId ?>">
                    <option value="">-- Select Event --</option>
                    <?php foreach ($events as $ev): ?><option value="<?= (int)$ev['id'] ?>" <?= $selectedEventId === (int)$ev['id'] ? 'selected' : '' ?>><?= e($ev['title']) ?><?= $ev['event_date'] ? ' — '.e(date('d M Y', strtotime($ev['event_date']))) : '' ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label for="service-type">3. Feature</label><select name="service_type" id="service-type" required>
                <?php foreach (['Decoration','Music & Sound','Photography'] as $t): ?><option value="<?= e($t) ?>" <?= ($editService['service_type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group"><label for="service-name">Service Name</label><input name="service_name" id="service-name" required value="<?= e($editService['service_name'] ?? '') ?>"></div>
            <div class="form-group"><label for="service-price">Price (Rs.)</label><input type="number" name="price" id="service-price" min="0" step="0.01" required value="<?= e($editService['price'] ?? '0') ?>"></div>
            <div class="form-group"><label for="pricing-unit">Pricing Unit</label><input name="pricing_unit" id="pricing-unit" required value="<?= e($editService['pricing_unit'] ?? 'per event') ?>"></div>
            <div class="form-group"><label for="service-description">Description</label><textarea name="description" id="service-description" rows="3"><?= e($editService['description'] ?? '') ?></textarea></div>
            <div class="form-group"><label for="service-icon">Font Awesome Icon</label><input name="icon" id="service-icon" value="<?= e($editService['icon'] ?? 'fas fa-star') ?>"></div>
            <label class="checkbox-row"><input type="checkbox" name="is_available" value="1" <?= (($editService['is_available'] ?? 1) ? 'checked' : '') ?>> Available to users</label>
            <button class="btn btn-primary" type="submit">Save Service</button>
            <?php if ($editService): ?><a href="services.php" class="btn btn-outline">Cancel</a><?php endif; ?>
        </form>
    </div>

    <div class="form-card">
        <h2>Existing Event Services</h2>
        <form method="GET" class="food-filter-bar">
            <select name="filter_venue" id="filter-service-venue"><option value="">All Venues</option><?php foreach ($venues as $v): ?><option value="<?= e($v) ?>" <?= $filterVenue === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            <select name="filter_event_id" id="filter-service-event"><option value="">All Events</option></select>
            <button class="btn btn-outline" type="submit">Filter</button>
            <a class="btn btn-outline" href="services.php">Reset</a>
        </form>
        <div class="table-responsive">
        <table class="admin-table"><thead><tr><th>Venue</th><th>Event</th><th>Feature</th><th>Service</th><th>Price</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr><td><?= e($row['venue']) ?></td><td><?= e($row['event_title']) ?></td><td><?= e($row['service_type']) ?></td><td><?= e($row['service_name']) ?></td><td>Rs. <?= number_format((float)$row['price'],2) ?> / <?= e($row['pricing_unit']) ?></td><td><?= $row['is_available'] ? 'Available' : 'Unavailable' ?></td><td><a class="btn btn-outline" href="services.php?edit=<?= (int)$row['id'] ?>">Edit</a> <form method="POST" style="display:inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn btn-danger" name="delete" value="<?= (int)$row['id'] ?>" type="submit" onclick="return confirm('Delete this service?')">Delete</button></form></td></tr>
        <?php endwhile; ?>
        </tbody></table></div>
    </div>
</div>
</section>
<script src="../assets/js/admin-event-services.js"></script>
<?php include '../includes/footer.php'; ?>
