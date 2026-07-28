<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Allow menu only for logged-in users
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$eventId = null;
$event = null;
$foods = null;
$restaurantList = [];

if (isset($_GET['event_id']) && is_numeric($_GET['event_id'])) {
    $eventId = (int)$_GET['event_id'];

    $eventStmt = $conn->prepare(
        'SELECT id, title FROM events WHERE id = ? LIMIT 1'
    );
    $eventStmt->bind_param('i', $eventId);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();

    if ($eventResult && $eventResult->num_rows > 0) {
        $event = $eventResult->fetch_assoc();
    } else {
        die('Event not found.');
    }
    $eventStmt->close();

    $foodStmt = $conn->prepare(
        'SELECT category, food_name, description, price, image FROM food_items WHERE event_id = ? ORDER BY category, food_name'
    );
    $foodStmt->bind_param('i', $eventId);
    $foodStmt->execute();
    $foods = $foodStmt->get_result();
    $foodStmt->close();
} else {
    $restaurantStmt = $conn->prepare(
        'SELECT e.id, e.title, COUNT(fi.id) AS item_count
         FROM events e
         JOIN food_items fi ON fi.event_id = e.id
         WHERE e.status = "Active"
         GROUP BY e.id
         ORDER BY item_count DESC, e.title ASC
         LIMIT 6'
    );
    $restaurantStmt->execute();
    $restaurantList = $restaurantStmt->get_result();
    $restaurantStmt->close();
}

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <?php if ($event): ?>
            <h1>Food Menu for <?= htmlspecialchars($event['title']) ?></h1>
            <p>Choose from delicious menu items with price, quantity, and food logo details.</p>
        <?php else: ?>
            <h1>Popular Restaurant Menus</h1>
            <p>Browse top restaurant menus and select an event menu to explore.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if (!$event && $restaurantList && $restaurantList->num_rows > 0): ?>
            <div class="restaurant-section">
                <h2 class="section-title">Popular Restaurants</h2>
                <div class="restaurant-grid">
                    <?php while ($restaurant = $restaurantList->fetch_assoc()): ?>
                        <div class="restaurant-card">
                            <div class="restaurant-logo">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <h3><?= htmlspecialchars($restaurant['title']) ?></h3>
                            <p><?= intval($restaurant['item_count']) ?> menu items</p>
                            <a href="menu.php?event_id=<?= $restaurant['id'] ?>" class="btn btn-outline">View Menu</a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($foods && $foods->num_rows > 0): ?>
            <div class="food-grid">
                <?php while ($food = $foods->fetch_assoc()): ?>
                    <?php
                        $foodImage = '../assets/images/default-food.png';
                        if (!empty($food['image']) && file_exists('../uploads/food-imges/' . $food['image'])) {
                            $foodImage = '../uploads/food-imges/' . $food['image'];
                        } elseif (!empty($food['image']) && file_exists('../assets/images/food/' . $food['image'])) {
                            $foodImage = '../assets/images/food/' . $food['image'];
                        }
                    ?>
                    <div class="food-card">
                        <div class="food-thumb">
                            <img src="<?= htmlspecialchars($foodImage) ?>" alt="<?= htmlspecialchars($food['food_name']) ?>">
                        </div>
                        <div class="food-content">
                            <div class="food-header">
                                <h3><?= htmlspecialchars($food['food_name']) ?></h3>
                                <span class="food-price">Rs. <?= number_format($food['price'], 2) ?></span>
                            </div>
                            <p><?= nl2br(htmlspecialchars($food['description'])) ?></p>
                            <div class="food-meta">
                                <span class="food-category"><i class="fas fa-tag"></i> <?= htmlspecialchars($food['category']) ?></span>
                                <span class="food-quantity"><i class="fas fa-hashtag"></i> Qty: 1</span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php elseif ($event): ?>
            <p>No food menu available for this event yet.</p>
        <?php endif; ?>

        <?php if ($event): ?>
            <div style="margin-top:30px;">
                <a href="event-details.php?id=<?= $event['id'] ?>" class="btn btn-outline">Back to Event</a>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>
