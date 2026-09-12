<?php
function getFoodMenu(mysqli $conn, int $eventId): mysqli_result
{
    $stmt = $conn->prepare("SELECT id, event_id, item_name, category, description, price, image, is_available FROM food_items WHERE event_id = ? AND is_available = 1 ORDER BY category, item_name");
    $stmt->bind_param('i', $eventId);
    $stmt->execute();
    return $stmt->get_result();
}
