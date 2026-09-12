<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

/* =========================================================
   GET VENUE ID
========================================================= */

$venueId = (int) ($_GET['venue_id'] ?? 0);

if ($venueId <= 0) {
    redirect('venue.php');
}

/* =========================================================
   GET PENDING BOOKING FROM SESSION
========================================================= */

$pending = $_SESSION['pending_booking'][$venueId] ?? null;

if (!$pending) {
    redirect('booking.php?venue_id=' . $venueId);
}

/* =========================================================
   GET VENUE
========================================================= */

$stmt = $conn->prepare("
    SELECT id, name, location, price, image
    FROM venues
    WHERE id = ?
      AND status = 'Active'
    LIMIT 1
");

if (!$stmt) {
    die('Database error while loading venue: ' . $conn->error);
}

$stmt->bind_param('i', $venueId);
$stmt->execute();

$venue = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$venue) {
    die('Venue not available.');
}

/* =========================================================
   GET GUEST COUNT
========================================================= */

$guests = max(1, (int) ($pending['guests'] ?? 1));


/* =========================================================
   GET SELECTED FOOD ITEMS
========================================================= */

$foodItems = [];

$foodIds = array_values(
    array_unique(
        array_filter(
            array_map('intval', (array) ($pending['food'] ?? []))
        )
    )
);

if (!empty($foodIds)) {

    $placeholders = implode(
        ',',
        array_fill(0, count($foodIds), '?')
    );

    $types = 'i' . str_repeat('i', count($foodIds));

    $sql = "
        SELECT
            id,
            item_name,
            category,
            price
        FROM food_items
        WHERE venue_id = ?
          AND is_available = 1
          AND id IN ($placeholders)
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die('Database error while loading food items: ' . $conn->error);
    }

    $params = array_merge([$venueId], $foodIds);

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $foodItems[] = $row;
    }

    $stmt->close();
}


/* =========================================================
   GET SELECTED VENUE SERVICES
========================================================= */

$selectedServices = [];

$serviceIds = array_values(
    array_unique(
        array_filter(
            array_map('intval', (array) ($pending['services'] ?? []))
        )
    )
);

if (!empty($serviceIds)) {

    $placeholders = implode(
        ',',
        array_fill(0, count($serviceIds), '?')
    );

    $types = 'i' . str_repeat('i', count($serviceIds));

    /*
       IMPORTANT:
       Final database uses venue_services
       NOT event_services
    */

    $sql = "
        SELECT
            id,
            service_type,
            service_name,
            price,
            pricing_unit
        FROM venue_services
        WHERE venue_id = ?
          AND is_available = 1
          AND id IN ($placeholders)
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die('Database error while loading services: ' . $conn->error);
    }

    $params = array_merge([$venueId], $serviceIds);

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $selectedServices[] = $row;
    }

    $stmt->close();
}


/* =========================================================
   CALCULATE FOOD TOTAL
========================================================= */

$foodTotal = 0;

foreach ($foodItems as $item) {

    $foodTotal +=
        (float) $item['price'] * $guests;
}


/* =========================================================
   CALCULATE SERVICE TOTAL
========================================================= */

$serviceTotal = 0;

foreach ($selectedServices as $service) {

    $unit = strtolower($service['pricing_unit']);

    $isPerGuest =
        $unit === 'per_guest'
        || $unit === 'per_person';

    $quantity = $isPerGuest ? $guests : 1;

    $serviceTotal +=
        (float) $service['price'] * $quantity;
}


/* =========================================================
   CALCULATE ESTIMATED TOTAL
========================================================= */

$venueCost = (float) $venue['price'];

$estimatedAmount = round(
    $venueCost +
    $foodTotal +
    $serviceTotal,
    2
);


/* =========================================================
   SAVE CALCULATION IN SESSION
========================================================= */

$pending['venue_cost'] = $venueCost;
$pending['food_total'] = $foodTotal;
$pending['service_total'] = $serviceTotal;
$pending['estimated_amount'] = $estimatedAmount;

$_SESSION['pending_booking'][$venueId] = $pending;


/* =========================================================
   PAGE HEADER
========================================================= */

include __DIR__ . '/includes/header.php';

?>

<section class="section">

```
<div class="container" style="max-width:1050px">

    <div class="booking-flow-card">

        <div class="booking-flow-header">

            <span class="eyebrow">
                Step 4 — Review Estimate
            </span>

            <h2>Review Your Initial Live Estimate</h2>

            <p>
                Everything is prepared for
                <strong><?= e($venue['name']) ?></strong>.
                No login was required to customize or estimate.
            </p>

        </div>


        <div class="review-grid">


            <!-- LEFT SIDE -->

            <div>


                <!-- EVENT DETAILS -->

                <div class="form-card">

                    <h3>Event Details</h3>

                    <p>
                        <strong>
                            <?= e($pending['event_name'] ?? 'Your Event') ?>
                        </strong>
                    </p>

                    <p>

                        <?= e($pending['event_type'] ?? '') ?>

                        ·

                        <?= !empty($pending['event_date'])
                            ? e(date(
                                'd M Y',
                                strtotime($pending['event_date'])
                            ))
                            : ''
                        ?>

                        ·

                        <?= e($pending['start_time'] ?? '') ?>

                        –

                        <?= e($pending['end_time'] ?? '') ?>

                    </p>

                    <p>
                        <?= number_format($guests) ?> Guests
                    </p>


                    <?php if (!empty($pending['special_requirements'])): ?>

                        <p>
                            <?= nl2br(
                                e($pending['special_requirements'])
                            ) ?>
                        </p>

                    <?php endif; ?>

                </div>


                <!-- FOOD -->

                <div class="form-card">

                    <h3>Selected Food</h3>


                    <?php if (!empty($foodItems)): ?>

                        <?php foreach ($foodItems as $item): ?>

                            <div class="summary-row">

                                <span>
                                    <?= e($item['item_name']) ?>
                                </span>

                                <strong>

                                    Rs.
                                    <?= number_format(
                                        (float)$item['price'] * $guests,
                                        2
                                    ) ?>

                                    <small>
                                        (<?= number_format($guests) ?> guests)
                                    </small>

                                </strong>

                            </div>

                        <?php endforeach; ?>


                    <?php else: ?>

                        <p>No food selected.</p>

                    <?php endif; ?>


                </div>


                <!-- SERVICES -->

                <div class="form-card">

                    <h3>Selected Services</h3>


                    <?php if (!empty($selectedServices)): ?>

                        <?php foreach ($selectedServices as $service): ?>

                            <?php

                            $unit = strtolower(
                                $service['pricing_unit']
                            );

                            $isPerGuest =
                                $unit === 'per_guest'
                                || $unit === 'per_person';

                            $servicePrice =
                                (float)$service['price']
                                * ($isPerGuest ? $guests : 1);

                            ?>


                            <div class="summary-row">

                                <span>

                                    <?= e($service['service_name']) ?>

                                    <small>
                                        (<?= e($service['pricing_unit']) ?>)
                                    </small>

                                </span>


                                <strong>

                                    Rs.
                                    <?= number_format(
                                        $servicePrice,
                                        2
                                    ) ?>

                                </strong>

                            </div>


                        <?php endforeach; ?>


                    <?php else: ?>

                        <p>No additional services selected.</p>

                    <?php endif; ?>


                </div>


            </div>


            <!-- RIGHT SIDE SUMMARY -->

            <div class="planner-summary">


                <div class="summary-heading">

                    <div>

                        <span class="eyebrow">
                            Initial Live Estimation
                        </span>

                        <h3>
                            <?= e($venue['name']) ?>
                        </h3>

                    </div>

                    <i class="fas fa-receipt"></i>

                </div>


                <div class="summary-line">

                    <span>Venue Cost</span>

                    <strong>
                        Rs. <?= number_format($venueCost, 2) ?>
                    </strong>

                </div>


                <div class="summary-line">

                    <span>Food</span>

                    <strong>
                        Rs. <?= number_format($foodTotal, 2) ?>
                    </strong>

                </div>


                <div class="summary-line">

                    <span>Services</span>

                    <strong>
                        Rs. <?= number_format($serviceTotal, 2) ?>
                    </strong>

                </div>


                <div class="summary-grand">

                    <span>ESTIMATED TOTAL</span>

                    <strong>
                        Rs. <?= number_format($estimatedAmount, 2) ?>
                    </strong>

                </div>


                <p class="estimate-note">

                    This is an initial estimate.
                    The admin will review the request and set
                    the final amount before payment.

                </p>


                <div class="action-buttons">


                    <a
                        href="booking.php?venue_id=<?= $venueId ?>"
                        class="btn btn-outline"
                    >
                        Edit Customization
                    </a>


                    <?php if (isLoggedIn()): ?>


                        <a
                            href="create-event.php?venue_id=<?= $venueId ?>"
                            class="btn btn-primary"
                        >
                            Create Event
                        </a>


                    <?php else: ?>


                        <a
                            href="login.php?redirect=<?= urlencode(
                                'create-event.php?venue_id=' . $venueId
                            ) ?>"
                            class="btn btn-primary"
                        >
                            Login to Create Event
                        </a>


                        <a
                            href="register.php?redirect=<?= urlencode(
                                'create-event.php?venue_id=' . $venueId
                            ) ?>"
                            class="btn btn-outline"
                        >
                            Register to Create Event
                        </a>


                    <?php endif; ?>


                </div>


            </div>


        </div>

    </div>

</div>
```

</section>

<style>

.review-grid {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 24px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}

.form-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 16px;
}

.form-card h3 {
    margin-top: 0;
}

.action-buttons {
    display: grid;
    gap: 10px;
    margin-top: 18px;
}

@media (max-width: 850px) {

    .review-grid {
        grid-template-columns: 1fr;
    }

}

</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
