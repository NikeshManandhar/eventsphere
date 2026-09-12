<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';


/* Allow menu only for logged-in users */

if(!isLoggedIn()){

    header("Location: login.php");
    exit();

}



if (!isset($_GET['event_id']) || !is_numeric($_GET['event_id'])) {

    header("Location: events.php");
    exit();

}


$eventId = (int)$_GET['event_id'];



/* Load Event */

$eventStmt = $conn->prepare("
    SELECT id, title 
    FROM events 
    WHERE id = ?
");

$eventStmt->bind_param("i",$eventId);

$eventStmt->execute();

$eventResult = $eventStmt->get_result();



if($eventResult->num_rows == 0){

    die("Event not found.");

}


$event = $eventResult->fetch_assoc();




/* Load Food Items */

$foodStmt = $conn->prepare("

    SELECT 
    category,
    item_name,
    description,
    price,
    image

    FROM food_items

    WHERE event_id = ?

    ORDER BY category, item_name

");


$foodStmt->bind_param("i",$eventId);

$foodStmt->execute();


$foods = $foodStmt->get_result();



include __DIR__ . '/includes/header.php';

?>



<section class="page-header">

<div class="container">

<a href="menu.php?event_id=<?= $event['id'] ?>" 
class="btn btn-outline">

🍽 View Food Menu

</a>

<p>
For:
<?= htmlspecialchars($event['title']) ?>
</p>

</div>

</section>




<section class="section">

<div class="container">


<?php if($foods->num_rows > 0): ?>


<div class="food-grid">



<?php

$currentCategory="";


while($food=$foods->fetch_assoc()):


if($currentCategory != $food['category']):

$currentCategory=$food['category'];

?>

<h3 class="food-heading">

<?= htmlspecialchars($currentCategory) ?>

</h3>


<?php endif; ?>



<?php

$foodImage="assets/images/hero.png";


if(
!empty($food['image']) &&
file_exists("uploads/food-images/".$food['image'])
){

$foodImage="uploads/food-images/".$food['image'];

}

?>



<div class="food-card">


<img

src="<?= htmlspecialchars($foodImage) ?>"

alt="<?= htmlspecialchars($food['item_name']) ?>"

>



<h4>

<?= htmlspecialchars($food['item_name']) ?>

</h4>



<span class="food-category">

<?= htmlspecialchars($food['category']) ?>

</span>



<p>

<?= nl2br(htmlspecialchars($food['description'])) ?>

</p>



<div class="food-price">

Rs. <?= number_format($food['price'],2) ?>

</div>



</div>



<?php endwhile; ?>


</div>



<?php else: ?>


<p>
No food menu available for this event yet.
</p>



<?php endif; ?>




<br>


<a href="event-details.php?id=<?= $event['id'] ?>" 
class="btn btn-outline">

Back to Event

</a>



</div>

</section>




<?php include __DIR__ . '/includes/footer.php'; ?>