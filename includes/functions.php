<?php

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isset($_SESSION['role']) && strtolower((string)$_SESSION['role']) === 'admin';
}

function dashboard_url(): string
{
    return SITE_URL . (isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function sanitize($data): string
{
    return trim((string)$data);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_login(string $loginUrl): void
{
    if (!isLoggedIn()) {
        redirect($loginUrl);
    }
}

function require_admin(string $loginUrl, string $fallbackUrl): void
{
    if (!isLoggedIn()) {
        redirect($loginUrl);
    }
    if (!isAdmin()) {
        redirect($fallbackUrl);
    }
}

function upload_image(array $file, string $directory, string $prefix = 'img_'): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Image upload failed.');
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $maxBytes = 5 * 1024 * 1024;

    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        throw new RuntimeException('Images must be between 1 byte and 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        throw new RuntimeException('Only real JPG, PNG and WEBP images are allowed.');
    }

    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Uploaded file is not a valid image.');
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create upload directory.');
    }

    $name = $prefix . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
    $target = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }

    return $name;
}

function delete_uploaded_file(?string $filename, string $directory): void
{
    if (!$filename) return;
    $path = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($filename);
    if (is_file($path)) @unlink($path);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) return '';
    $typeClass = htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8');
    $msg = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
    return "<div class=\"flash-toast flash-{$typeClass}\" role=\"alert\" onclick=\"this.remove()\">
        <span>{$msg}</span>
        <button type=\"button\" class=\"flash-close\">&times;</button>
    </div>";
}

function format_price(float $price): string
{
    return 'Rs. ' . number_format($price, 2);
}

function format_date(string $date, string $format = 'd M Y'): string
{
    $time = strtotime($date);
    return $time ? date($format, $time) : $date;
}

function get_status_badge(string $status, string $type = 'booking'): string
{
    $statusLower = strtolower(trim($status));
    $classMap = [
        'active' => 'badge-success',
        'confirmed' => 'badge-success',
        'paid' => 'badge-success',
        'pending' => 'badge-warning',
        'inactive' => 'badge-secondary',
        'cancelled' => 'badge-danger',
        'failed' => 'badge-danger',
        'refunded' => 'badge-info'
    ];
    $badgeClass = $classMap[$statusLower] ?? 'badge-secondary';
    return '<span class="status-badge ' . $badgeClass . '">' . htmlspecialchars(ucfirst($status)) . '</span>';
}

function get_event_ratings(mysqli $conn, int $eventId): array
{
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) AS total_reviews,
            COALESCE(AVG(rating), 0) AS avg_rating
        FROM feedback
        WHERE event_id = ?
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc() ?: ['total_reviews' => 0, 'avg_rating' => 0];
    $stmt->close();
    
    return [
        'total' => (int)$stats['total_reviews'],
        'avg' => round((float)$stats['avg_rating'], 1)
    ];
}

function upsert_payment_record(
    mysqli $conn,
    int $bookingId,
    int $userId,
    float $amount,
    string $method,
    string $status = 'Pending',
    ?string $transactionId = null,
    ?string $gatewayResponse = null
): void {
    $find = $conn->prepare("SELECT id FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
    $find->bind_param('i', $bookingId);
    $find->execute();
    $existing = $find->get_result()->fetch_assoc();
    $find->close();

    $paidAt = $status === 'Paid' ? date('Y-m-d H:i:s') : null;

    if ($existing) {
        $stmt = $conn->prepare("
            UPDATE payments
            SET user_id = ?, amount = ?, payment_method = ?, transaction_id = ?,
                status = ?, gateway_response = ?, paid_at = ?
            WHERE id = ?
        ");
        $paymentId = (int)$existing['id'];
        $stmt->bind_param('idsssssi', $userId, $amount, $method, $transactionId, $status, $gatewayResponse, $paidAt, $paymentId);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO payments
                (booking_id, user_id, amount, payment_method, transaction_id, status, gateway_response, paid_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('iidsssss', $bookingId, $userId, $amount, $method, $transactionId, $status, $gatewayResponse, $paidAt);
    }
    $stmt->execute();
    $stmt->close();
}

function booking_totals(mysqli $conn, int $bookingId, ?int $userId = null): array
{
    $sql = "SELECT b.quantity, e.price AS booking_price,
               COALESCE(SUM(CASE WHEN bf.total_price > 0 THEN bf.total_price ELSE bf.unit_price END), 0) AS food_total
            FROM bookings b
            INNER JOIN events e ON e.id = b.event_id
            LEFT JOIN booking_food_items bf ON bf.booking_id = b.id
            WHERE b.id = ?";
    if ($userId !== null) $sql .= " AND b.user_id = ?";
    $sql .= " GROUP BY b.id, b.quantity, e.price";
    $stmt = $conn->prepare($sql);
    if ($userId !== null) $stmt->bind_param('ii', $bookingId, $userId);
    else $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: ['quantity'=>0,'booking_price'=>0,'food_total'=>0];
    $stmt->close();
    $bookingBaseTotal = (float)$row['booking_price'] * (int)$row['quantity'];
    $foodTotal = (float)$row['food_total'];
    return ['booking_base_total'=>$bookingBaseTotal,'food_total'=>$foodTotal,'grand_total'=>$bookingBaseTotal+$foodTotal];
}

/**
 * Calculate the authoritative booking amount from the event booking, selected food,
 * and selected event services. Prices are read from booking snapshots.
 */
if (!function_exists('calculate_booking_total')) {
    function calculate_booking_total(mysqli $conn, int $bookingId, int $userId = 0): array
    {
        $sql = "SELECT b.quantity, e.price AS booking_price,
                       COALESCE((SELECT SUM(CASE WHEN bf.total_price > 0 THEN bf.total_price ELSE bf.unit_price END) FROM booking_food_items bf WHERE bf.booking_id=b.id),0) AS food_total,
                       COALESCE((SELECT SUM(bs.unit_price) FROM booking_event_services bs WHERE bs.booking_id=b.id),0) AS service_total
                FROM bookings b INNER JOIN events e ON e.id=b.event_id
                WHERE b.id=?" . ($userId > 0 ? " AND b.user_id=?" : "") . " LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($userId > 0) $stmt->bind_param('ii', $bookingId, $userId);
        else $stmt->bind_param('i', $bookingId);
        $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$row) return ['booking_base_total'=>0.0,'food_total'=>0.0,'service_total'=>0.0,'total'=>0.0];
        $base=(float)$row['booking_price']*(int)$row['quantity'];
        $food=(float)$row['food_total']; $services=(float)$row['service_total'];
        return ['quantity'=>(int)$row['quantity'],'booking_price'=>(float)$row['booking_price'],'booking_base_total'=>$base,'food_total'=>$food,'service_total'=>$services,'total'=>round($base+$food+$services,2)];
    }
}


/**
 * Create an in-app notification for a user.
 * Notifications are shown in user/notifications.php.
 */
function create_user_notification(mysqli $conn, int $userId, int $bookingId, string $title, string $message, string $type = 'booking'): bool
{
    if ($userId <= 0 || $bookingId <= 0) {
        return false;
    }

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, booking_id, title, message, type)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('iisss', $userId, $bookingId, $title, $message, $type);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}
