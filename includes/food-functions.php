<?php

function getFoodMenu($conn, $event_id)
{
    $stmt = $conn->prepare("
        SELECT *
        FROM food_menu
        WHERE event_id=?
        AND status='Available'
        ORDER BY category, food_name
    ");

    $stmt->bind_param("i",$event_id);

    $stmt->execute();

    return $stmt->get_result();
}