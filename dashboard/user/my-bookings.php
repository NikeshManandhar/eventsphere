<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

/* -----------------------------
LOGIN CHECK
------------------------------ */

if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

if (isAdmin()) {
    header("Location: ../admin/index.php");
    exit();
}

$userId = $_SESSION['user_id'];

/* -----------------------------
SUCCESS / ERROR MESSAGE
------------------------------ */

$message = "";

if (isset($_GET['msg'])) {

    switch ($_GET['msg']) {

        case "payment_success":
            $message = "<div class='success'>✅ Payment completed successfully.</div>";
            break;

        case "payment_failed":
            $message = "<div class='error'>❌ Payment failed.</div>";
            break;

        case "already_paid":
            $message = "<div class='info'>ℹ Booking already paid.</div>";
            break;

        case "deleted":
            $message = "<div class='success'>✅ Booking deleted successfully.</div>";
            break;

        case "error":
            $message = "<div class='error'>❌ Something went wrong.</div>";
            break;
        case "not_allowed":
            $message = "<div class='error'>❌ You cannot delete this booking.</div>";
            break;
    }

}

/* -----------------------------
SEARCH
------------------------------ */

$search = "";

if (isset($_GET['search'])) {

    $search = trim($_GET['search']);

}

/* -----------------------------
 PAGINATION
------------------------------ */

$limit = 10;

$page = isset($_GET['page']) && is_numeric($_GET['page'])
    ? (int)$_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;

/* -----------------------------
 TOTAL RECORDS
------------------------------ */

$countSql = "

SELECT COUNT(*)

FROM bookings b

INNER JOIN events e

ON b.event_id=e.id

WHERE b.user_id=?

AND (

e.title LIKE CONCAT('%', ?, '%')

OR

b.booking_reference LIKE CONCAT('%', ?, '%')

)

";

$countStmt = $conn->prepare($countSql);

$countStmt->bind_param("iss",
    $userId,
    $search,
    $search
);

$countStmt->execute();

$countStmt->bind_result($totalRows);

$countStmt->fetch();

$countStmt->close();
$totalPages = max(1, ceil($totalRows / $limit));

/* -----------------------------
BOOKINGS QUERY
------------------------------ */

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

e.location,

e.venue,

e.event_date,

e.event_time,

e.price,

e.image

FROM bookings b

INNER JOIN events e

ON b.event_id=e.id

WHERE b.user_id=?

AND (

e.title LIKE CONCAT('%', ?, '%')

OR

b.booking_reference LIKE CONCAT('%', ?, '%')

)

ORDER BY b.booking_date DESC

LIMIT ?, ?

";

$stmt = $conn->prepare($sql);

$stmt->bind_param(

    "issii",

    $userId,

    $search,

    $search,

    $offset,

    $limit

);

$stmt->execute();

$result = $stmt->get_result();

include '../../includes/header.php';
include 'navbar.php'; ?>

<div class="dashboard-wrapper">

<section class="dashboard">
<div class="dashboard-header">

    <div>
        <h1>📅 My Bookings</h1>
        <p>View, manage and pay for all your event bookings.</p>
    </div>

    <form method="GET" class="search-form">

        <input
            type="text"
            name="search"
            value="<?= htmlspecialchars($search) ?>"
            placeholder="Search booking...">

        <button class="btn btn-primary">
            Search
        </button>

    </form>

</div>

<?= $message ?>

<?php if($result->num_rows>0): ?>

<div class="table-responsive">

<table class="dashboard-table">

<thead>

<tr>
<th>Image</th>
<th>Booking Ref</th>
<th>Event</th>

<th>Venue</th>

<th>Location</th>

<th>Date</th>

<th>Time</th>
<th>Price</th>

<th>Total</th>

<th>Payment Method</th>

<th>Payment Status</th>

<th>Booking Status</th>
</tr>

</thead>

<tbody>

<?php

$count = $offset + 1;

while($row = $result->fetch_assoc()):

?>

<tr>

<td>

<?= $count++ ?>

</td>

<td>

<?php
$image = "../../assets/images/events/default.jpg";

if (
    !empty($row['image']) &&
    file_exists("../../uploads/event-images/" . $row['image'])
) {
    $image = "../../uploads/event-images/" . $row['image'];
}?>

<img
src="<?= $image ?>"
alt="<?= htmlspecialchars($row['title']) ?>"
style="
width:80px;
height:60px;
object-fit:cover;
border-radius:8px;
">

</td>

<td>

<strong>

<?= htmlspecialchars($row['booking_reference']) ?>

</strong>

</td>

<td>

<?= htmlspecialchars($row['title']) ?>

</td>

<td>

<?= htmlspecialchars($row['venue']) ?>

</td>

<td>

<?= htmlspecialchars($row['location']) ?>

</td>

<td>

<?= date("d M Y",strtotime($row['event_date'])) ?>

</td>

<td>

<?= date("h:i A",strtotime($row['event_time'])) ?>

</td>

<td>

<?= (int)$row['quantity'] ?>

</td>

<td>

Rs.
<?= number_format($row['price'],2) ?>

</td>

<td>

<strong>

Rs.
<?= number_format($row['total_amount'],2) ?>

</strong>

</td>

<td>

<?= ucfirst(htmlspecialchars($row['payment_method'])) ?>

</td>

<td>

<?php

switch (strtolower($row['payment_status'])) {

    case 'paid':
        echo "<span class='badge success'>Paid</span>";
        break;

    case 'pending':
        echo "<span class='badge warning'>Pending</span>";
        break;

    case 'failed':
        echo "<span class='badge danger'>Failed</span>";
        break;

    default:
        echo htmlspecialchars($row['payment_status']);
}

?>

</td>

<td>

<?php

switch (strtolower($row['booking_status'])) {

    case 'confirmed':
        echo "<span class='badge success'>Confirmed</span>";
        break;

    case 'pending':
        echo "<span class='badge warning'>Pending</span>";
        break;

    case 'cancelled':
        echo "<span class='badge danger'>Cancelled</span>";
        break;

    default:
        echo htmlspecialchars($row['booking_status']);
}

?>

</td>

<td>
    <?= date("d M Y", strtotime($row['booking_date'])) ?>
</td>

<!-- =========================
    PAY NOW
========================= -->
<td>

<?php if (strtolower($row['payment_status']) == 'pending'): ?>

<a href="../../pages/payment.php?booking_id=<?= $row['booking_id']; ?>" class="btn btn-primary btn-sm">
    💳 Pay Now
</a>

<?php else: ?>

<span class="badge success">Paid</span>

<?php endif; ?>

</td>

<!-- =========================
DELETE
========================= -->
<td>

<?php if (
    strtolower($row['booking_status']) == 'pending' &&
    strtolower($row['payment_status']) == 'pending'
): ?>

<a href="delete-booking.php?id=<?= $row['booking_id']; ?>"
   class="btn btn-danger btn-sm"
   onclick="return confirm('Delete this booking?')">

🗑 Delete

</a>

<?php else: ?>

-

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<!-- =========================
PAGINATION
========================= -->

<?php if ($totalPages > 1): ?>

<div class="pagination">

<?php for ($i = 1; $i <= $totalPages; $i++): ?>

<a
href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
class="<?= ($page == $i) ? 'active' : '' ?>">

<?= $i ?>

</a>

<?php endfor; ?>

</div>

<?php endif; ?>

<?php else: ?>

<div class="empty-box">

<img
src="../../assets/images/empty-booking.svg"
alt="No Bookings"
style="width:180px;margin-bottom:20px;">

<h2>No Bookings Found</h2>

<p>

You haven't booked any events yet.

</p>

<a
href="../../pages/events.php"
class="btn btn-primary">

Browse Events

</a>

</div>

<?php endif; ?>

</div>

</section>

</div>

<?php

$stmt->close();
$conn->close();

include '../../includes/footer.php';

?>