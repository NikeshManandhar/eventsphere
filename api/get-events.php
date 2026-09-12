<?php

/* =========================================
   EVENTSPHERE - GET EVENTS API
========================================= */

header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';
require_once '../includes/db_connect.php';


/* =========================================
   HELPER FUNCTION
========================================= */

function sendResponse(
    bool $success,
    string $message = '',
    array $data = [],
    int $statusCode = 200
): void {

    http_response_code($statusCode);

    echo json_encode(
        [
            'success' => $success,
            'message' => $message,
            'data' => $data
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/* =========================================
   CHECK DATABASE CONNECTION
========================================= */

if (!isset($conn) || !$conn) {

    sendResponse(
        false,
        'Database connection failed.',
        [],
        500
    );
}


/* =========================================
   GET FILTERS
========================================= */

$search = trim($_GET['search'] ?? '');

$status = trim($_GET['status'] ?? '');

$dateFrom = trim($_GET['date_from'] ?? '');

$category = trim($_GET['category'] ?? '');

$limit = isset($_GET['limit'])
    ? (int) $_GET['limit']
    : 50;

$offset = isset($_GET['offset'])
    ? (int) $_GET['offset']
    : 0;


/* =========================================
   VALIDATE LIMIT / OFFSET
========================================= */

if ($limit < 1) {
    $limit = 50;
}

if ($limit > 100) {
    $limit = 100;
}

if ($offset < 0) {
    $offset = 0;
}


/* =========================================
   BUILD QUERY
========================================= */

$where = [];

$params = [];

$types = "";


/* -----------------------------------------
   SEARCH
----------------------------------------- */

if ($search !== '') {

    $where[] = "
        (
            e.title LIKE ?
            OR e.description LIKE ?
            OR e.venue LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}


/* -----------------------------------------
   STATUS
----------------------------------------- */

if ($status !== '') {

    $allowedStatuses = [
        'Active',
        'Inactive',
        'Cancelled'
    ];

    if (in_array($status, $allowedStatuses, true)) {

        $where[] = "e.status = ?";

        $params[] = $status;

        $types .= "s";
    }
}


/* -----------------------------------------
   DATE FROM
----------------------------------------- */

if ($dateFrom !== '') {
    $date = DateTime::createFromFormat('Y-m-d', $dateFrom);
    if ($date && $date->format('Y-m-d') === $dateFrom) {
        $where[] = 'e.event_date >= ?';
        $params[] = $dateFrom;
        $types .= 's';
    }
}

/* -----------------------------------------
   CATEGORY
----------------------------------------- */

if ($category !== '') {

    /*
     * Supports databases where events has
     * category_id and event_categories exists.
     */

    if (is_numeric($category)) {

        $where[] = "e.category_id = ?";

        $params[] = (int) $category;

        $types .= "i";

    } else {

        $where[] = "c.name = ?";

        $params[] = $category;

        $types .= "s";
    }
}


/* =========================================
   WHERE CLAUSE
========================================= */

$whereSQL = '';

if (!empty($where)) {

    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}


/* =========================================
   FETCH EVENTS
========================================= */

$sql = "
    SELECT
        e.id,
        e.title,
        e.description,
        e.venue,
        e.location,
        e.event_date,
        e.event_time,
        e.price,
        e.image,
        e.status,
        e.created_at,
        e.venue_id,
        v.name AS venue_name,
        v.capacity AS venue_capacity,
        COALESCE(NULLIF(e.price,0), v.price, 0) AS booking_price,

        c.name AS category_name

    FROM events e

    LEFT JOIN venues v ON v.id = e.venue_id
    LEFT JOIN event_categories c
        ON e.category_id = c.id

    $whereSQL

    ORDER BY
        e.event_date ASC,
        e.event_time ASC

    LIMIT ?
    OFFSET ?
";


$stmt = $conn->prepare($sql);


if (!$stmt) {

    sendResponse(
        false,
        'Unable to prepare database query.',
        [],
        500
    );
}


/* =========================================
   ADD LIMIT / OFFSET
========================================= */

$params[] = $limit;
$params[] = $offset;

$types .= "ii";


/* =========================================
   BIND PARAMETERS
========================================= */

$stmt->bind_param(
    $types,
    ...$params
);


/* =========================================
   EXECUTE QUERY
========================================= */

if (!$stmt->execute()) {

    $stmt->close();

    sendResponse(
        false,
        'Unable to fetch events.',
        [],
        500
    );
}


/* =========================================
   GET RESULT
========================================= */

$result = $stmt->get_result();


$events = [];


while ($row = $result->fetch_assoc()) {

    /* -------------------------------------
       FORMAT IMAGE PATH
    ------------------------------------- */

    $image = $row['image'];

    if (!empty($image)) {

        /*
         * If database contains only filename:
         * event.jpg
         *
         * convert to:
         * assets/uploads/events/event.jpg
         */

        if (
            strpos($image, 'http://') !== 0 &&
            strpos($image, 'https://') !== 0 &&
            strpos($image, '/') !== 0
        ) {

            $image = '../uploads/event-images/' . rawurlencode(basename($image));
        }
    }


    /* -------------------------------------
       FORMAT EVENT
    ------------------------------------- */

    $events[] = [

        'id' => (int) $row['id'],

        'title' => $row['title'],

        'description' => $row['description'],

        'venue' => $row['venue'],

        'event_date' => $row['event_date'],

        'event_time' => $row['event_time'],

        'price' => (float) $row['booking_price'],

        'venue_id' => (int) ($row['venue_id'] ?? 0),

        'venue_name' => $row['venue_name'] ?? $row['venue'],

        'capacity' => (int) ($row['venue_capacity'] ?? 0),

        'image' => $image,

        'status' => $row['status'],

        'category' => $row['category_name'] ?? null,

        'created_at' => $row['created_at']

    ];
}


$stmt->close();


/* =========================================
   RETURN RESPONSE
========================================= */

sendResponse(
    true,
    count($events) . ' event(s) found.',
    $events
);