<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_login('../login.php');

$userId = (int)$_SESSION['user_id'];

// Mark notifications as read when the user opens this page.
$readStmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$readStmt->bind_param('i', $userId);
$readStmt->execute();
$readStmt->close();

$stmt = $conn->prepare("
    SELECT n.*, b.booking_reference
    FROM notifications n
    LEFT JOIN bookings b ON b.id = n.booking_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$notifications = $stmt->get_result();
include __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="section-top">
            <div>
                <span class="eyebrow">My Account</span>
                <h1>Notifications</h1>
                <p class="section-subtitle">Updates about your EventSphere bookings.</p>
            </div>
            <a class="btn btn-outline" href="dashboard.php">Back to Dashboard</a>
        </div>

        <div class="feature" style="max-width:850px;margin:0 auto;">
            <?php if ($notifications && $notifications->num_rows > 0): ?>
                <?php while ($item = $notifications->fetch_assoc()): ?>
                    <article style="padding:16px 0;border-bottom:1px solid #e5e7eb;">
                        <h3 style="margin:0 0 6px;color:#147d70;">
                            <?= e($item['title']) ?>
                        </h3>
                        <p style="margin:0 0 8px;"><?= e($item['message']) ?></p>
                        <?php if (!empty($item['booking_reference'])): ?>
                            <small>Booking reference: <strong><?= e($item['booking_reference']) ?></strong></small><br>
                        <?php endif; ?>
                        <small style="color:#64748b;"><?= e(date('d M Y, h:i A', strtotime($item['created_at']))) ?></small>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <p>You have no notifications yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php
$stmt->close();
include __DIR__ . '/../includes/footer.php';
?>
