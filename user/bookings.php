<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

if (isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$search = trim($_GET['search'] ?? '');
$filterStatus = strtolower(trim($_GET['status'] ?? 'all'));

// Build where clause
$where = ["b.user_id = ?"];
$params = [$userId];
$types = "i";

if ($search !== '') {
    $where[] = "(e.title LIKE ? OR b.booking_reference LIKE ? OR e.venue LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($filterStatus === 'paid' || $filterStatus === 'confirmed') {
    $where[] = "(b.payment_status = 'Paid' OR b.booking_status = 'Confirmed')";
} elseif ($filterStatus === 'pending') {
    $where[] = "b.payment_status = 'Pending' AND b.booking_status <> 'Cancelled'";
} elseif ($filterStatus === 'cancelled') {
    $where[] = "b.booking_status = 'Cancelled'";
}

$whereSql = implode(' AND ', $where);

// Count total for pagination
$countSql = "
    SELECT COUNT(*) 
    FROM bookings b
    INNER JOIN events e ON b.event_id = e.id
    WHERE $whereSql
";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();

$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalPages = max(1, ceil($totalRows / $limit));
$offset = ($page - 1) * $limit;

// Fetch Bookings
$sql = "
    SELECT 
        b.id AS booking_id,
        b.booking_reference,
        b.quantity,
        b.total_amount,
        b.payment_method,
        b.payment_status,
        b.transaction_id,
        b.booking_status,
        b.booking_date,
        e.id AS event_id,
        e.title,
        e.venue,
        e.location,
        e.event_date,
        e.event_time,
        e.price AS booking_price,
        e.image,
        (SELECT COUNT(*) FROM booking_food_items bf WHERE bf.booking_id = b.id) AS food_count
    FROM bookings b
    INNER JOIN events e ON b.event_id = e.id
    WHERE $whereSql
    ORDER BY b.id DESC
    LIMIT ? OFFSET ?
";

$fetchParams = array_merge($params, [$limit, $offset]);
$fetchTypes = $types . "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($fetchTypes, ...$fetchParams);
$stmt->execute();
$result = $stmt->get_result();

include __DIR__ . '/../includes/header.php';
if(($_GET['msg']??'')==='submitted'): ?><div class='container' style='margin-top:20px'><div class='alert alert-success'>Booking request submitted. The admin will review it and set the final amount before payment.</div></div><?php endif; ?>
?>



<div class="dashboard-wrapper">
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                <div>
                    <h1>My Bookings</h1>
                    <p>Track your venue bookings, estimated costs, final amounts and payments.</p>
                </div>
                <a href="events.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Book Another Event
                </a>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="bookings-toolbar" style="margin-bottom: 25px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:15px; align-items:center;">
                <!-- Status Filter Tabs -->
                <div class="category-pills" style="margin: 0;">
                    <a href="bookings.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>" class="pill <?= $filterStatus === 'all' ? 'active' : '' ?>">All (<?= $totalRows ?>)</a>
                    <a href="bookings.php?status=confirmed<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="pill <?= $filterStatus === 'confirmed' ? 'active' : '' ?>">Confirmed / Paid</a>
                    <a href="bookings.php?status=pending<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="pill <?= $filterStatus === 'pending' ? 'active' : '' ?>">Pending Payment</a>
                    <a href="bookings.php?status=cancelled<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="pill <?= $filterStatus === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
                </div>

                <!-- Search Input -->
                <form method="GET" class="search-box-compact">
                    <?php if ($filterStatus !== 'all'): ?>
                        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
                    <?php endif; ?>
                    <input type="text" name="search" placeholder="Search reference or event..." value="<?= e($search) ?>" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">
                    <button type="submit" class="btn btn-primary" style="padding: 8px 14px; font-size: 14px;">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="bookings.php<?= $filterStatus !== 'all' ? '?status=' . $filterStatus : '' ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 14px;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bookings List -->
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="bookings-grid-list">
                    <?php while ($bk = $result->fetch_assoc()): 
                        $isPaid = (strtolower($bk['payment_status']) === 'paid');
                        $isCancelled = (strtolower($bk['booking_status']) === 'cancelled');
                        $img = 'assets/images/hero.png';
                        if (!empty($bk['image']) && is_file('../uploads/event-images/' . $bk['image'])) {
                            $img = '../uploads/event-images/' . $bk['image'];
                        }
                    ?>
                        <div class="booking-card-item fade-up">
                            <div class="booking-card-image">
                                <img src="<?= e($img) ?>" alt="<?= e($bk['title']) ?>">
                                <span class="booking-ref-badge"><?= e($bk['booking_reference']) ?></span>
                            </div>

                            <div class="booking-card-content">
                                <div class="booking-card-top">
                                    <h3><a href="../event-details.php?id=<?= $bk['event_id'] ?>"><?= e($bk['title']) ?></a></h3>
                                    <div class="status-group">
                                        <?= get_status_badge($bk['payment_status']) ?>
                                        <?= get_status_badge($bk['booking_status']) ?>
                                    </div>
                                </div>

                                <div class="booking-details-meta">
                                    <p><i class="fas fa-calendar-alt"></i> <?= date('D, d M Y', strtotime($bk['event_date'])) ?> <?= !empty($bk['event_time']) ? '· ' . date('h:i A', strtotime($bk['event_time'])) : '' ?></p>
                                    <p><i class="fas fa-map-marker-alt"></i> <?= e($bk['venue']) ?><?= !empty($bk['location']) ? ', ' . e($bk['location']) : '' ?></p>
                                    <p><i class="fas fa-calendar-check"></i> <strong><?= (int)$bk['quantity'] ?> Guest(s)</strong> <?= (int)$bk['food_count'] > 0 ? "· <i class='fas fa-utensils'></i> " . (int)$bk['food_count'] . " Food Item(s)" : '' ?></p>
                                </div>

                                <div class="booking-card-footer">
                                    <div class="booking-amount-box">
                                        <small>Total Amount</small>
                                        <strong>Rs. <?= number_format((float)$bk['total_amount'], 2) ?></strong>
                                    </div>

                                    <div class="booking-action-buttons">
                                        <?php if ($isPaid || strtolower($bk['booking_status']) === 'confirmed'): ?>
                                            <a href="../payment-success.php?booking_id=<?= $bk['booking_id'] ?>" class="btn btn-primary">
                                                <i class="fas fa-qrcode"></i> Print Booking Confirmation
                                            </a>
                                            <a href="../event-details.php?id=<?= $bk['event_id'] ?>#reviews" class="btn btn-outline">
                                                <i class="fas fa-star"></i> Leave Review
                                            </a>
                                        <?php elseif (!$isCancelled && strtolower($bk['booking_status']) === 'payment required'): ?>
                                            <a href="../payment.php?booking_id=<?= $bk['booking_id'] ?>" class="btn btn-success">
                                                <i class="fas fa-credit-card"></i> Pay Now
                                            </a>
                                            <a href="customize-event.php?booking_id=<?= $bk['booking_id'] ?>" class="btn btn-outline">
                                                <i class="fas fa-utensils"></i> Edit Food
                                            </a>
                                            <form method="POST" action="../delete-booking.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to cancel this booking? Your venue booking slot will be released.');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="booking_id" value="<?= $bk['booking_id'] ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php elseif (!$isCancelled): ?>
                                            <span class="badge badge-secondary">Awaiting admin review</span>
                                            <a href="customize-event.php?booking_id=<?= $bk['booking_id'] ?>" class="btn btn-outline">
                                                <i class="fas fa-utensils"></i> Edit Food
                                            </a>
                                            <form method="POST" action="../delete-booking.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to cancel this booking? Your venue booking slot will be released.');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="booking_id" value="<?= $bk['booking_id'] ?>">
                                                <button type="submit" class="btn btn-danger">Cancel</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Booking Cancelled</span>
                                            <a href="../event-details.php?id=<?= $bk['event_id'] ?>" class="btn btn-outline">Re-book Event</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination-wrapper" style="margin-top: 30px; display:flex; justify-content:center; gap: 8px;">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="?page=<?= $p ?><?= $filterStatus !== 'all' ? '&status=' . $filterStatus : '' ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>" style="padding: 6px 14px;">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="empty-box" style="padding: 60px 20px; text-align: center; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                    <i class="fas fa-calendar-check" style="font-size: 50px; color: #cbd5e1; margin-bottom: 15px;"></i>
                    <h3>No Bookings Found</h3>
                    <p style="color: #64748b; margin-bottom: 20px;">You don't have any bookings matching your current filter.</p>
                    <a href="events.php" class="btn btn-primary">
                        <i class="fas fa-search"></i> Explore Upcoming Events
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php 
$stmt->close();
include __DIR__ . '/../includes/footer.php'; 
?>