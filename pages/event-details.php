<?php

require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';


/* ===============================
   CHECK EVENT ID
================================ */

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){

    header("Location: events.php");
    exit();

}


$id = intval($_GET['id']);



/* ===============================
   FETCH EVENT DETAILS
================================ */

$stmt = $conn->prepare("

SELECT 
e.*,
c.name AS category_name

FROM events e

LEFT JOIN event_categories c
ON e.category_id = c.id

WHERE e.id = ?

LIMIT 1

");


$stmt->bind_param("i",$id);

$stmt->execute();


$result = $stmt->get_result();



if($result->num_rows == 0){

    die("Event not found");

}


$event = $result->fetch_assoc();




/* ===============================
   FETCH FOOD MENU
================================ */


$foodStmt = $conn->prepare("

SELECT 
id,
category,
food_name,
description,
price,
image

FROM food_items

WHERE event_id = ?

ORDER BY category

");


$foodStmt->bind_param("i",$id);

$foodStmt->execute();


$foodItems = $foodStmt->get_result();




/* ===============================
   EVENT IMAGE
================================ */


$eventImage = "../assets/images/default-event.jpg";


if(
!empty($event['image']) &&
file_exists("../uploads/event-images/".$event['image'])
){

    $eventImage =
    "../uploads/event-images/".$event['image'];

}



include '../includes/header.php';

?>



<section class="section">


<div class="container">



<div class="event-details">



<!-- EVENT IMAGE -->

<div class="event-image">

<img

src="<?= htmlspecialchars($eventImage) ?>"

alt="<?= htmlspecialchars($event['title']) ?>"

style="
width:100%;
height:450px;
object-fit:cover;
border-radius:10px;
"

>


</div>






<!-- EVENT INFO -->


<div class="event-info">


<h1>

<?= htmlspecialchars($event['title']) ?>

</h1>



<p>
<strong>Category:</strong>

<?= htmlspecialchars($event['category_name'] ?? 'N/A') ?>

</p>



<p>
<strong>Venue:</strong>

<?= htmlspecialchars($event['venue']) ?>

</p>



<p>
<strong>Location:</strong>

<?= htmlspecialchars($event['location']) ?>

</p>




<p>

<strong>Date:</strong>

<?= date("d M Y",strtotime($event['event_date'])) ?>

</p>



<p>

<strong>Time:</strong>

<?= date("h:i A",strtotime($event['event_time'])) ?>

</p>




<p>

<strong>Ticket Price:</strong>

Rs. <?= number_format($event['price'],2) ?>

</p>





<?php if(!empty($event['venue_cost'])): ?>

<p>

<strong>Venue Cost:</strong>

Rs. <?= number_format($event['venue_cost'],2) ?>

</p>


<?php endif; ?>





<p>

<strong>Capacity:</strong>

<?= htmlspecialchars($event['capacity']) ?>

</p>





<p>

<strong>Status:</strong>

<?= htmlspecialchars($event['status']) ?>

</p>






<h3>Description</h3>

<hr>


<p>

<?= nl2br(htmlspecialchars($event['description'])) ?>

</p>






<!-- =========================
      FOOD MENU
========================= -->


<h2>

🍽 Food Menu

</h2>



<?php if($foodItems->num_rows > 0): ?>



<div class="food-menu-grid">



<?php while($food=$foodItems->fetch_assoc()): ?>



<div class="food-card">



<?php

$foodImage="../assets/images/default-food.jpg";


if(
!empty($food['image']) &&
file_exists("../uploads/food-images/".$food['image'])
){

$foodImage="../uploads/food-images/".$food['image'];

}

?>



<img

src="<?= htmlspecialchars($foodImage) ?>"

alt="<?= htmlspecialchars($food['food_name']) ?>"

style="
width:200px;
height:150px;
object-fit:cover;
border-radius:10px;
"

>



<h3>

<?= htmlspecialchars($food['food_name']) ?>

</h3>



<p>

<?= htmlspecialchars($food['description']) ?>

</p>



<p>

<strong>Category:</strong>

<?= htmlspecialchars($food['category']) ?>

</p>




<h4>

Rs. <?= number_format($food['price'],2) ?>

</h4>



</div>



<?php endwhile; ?>



</div>



<?php else: ?>


<p>

No food menu available for this event.

</p>


<?php endif; ?>







<br>



<!-- BOOK BUTTON -->


<?php if(isLoggedIn()): ?>


<a

href="booking.php?id=<?= $event['id'] ?>"

class="btn btn-success"

>

Book Event

</a>



<?php else: ?>


<a

href="login.php"

class="btn btn-primary"

>

Login to Continue

</a>


<?php endif; ?>




<a

href="events.php"

class="btn btn-outline"

>

Back to Events

</a>




</div>


</div>


</div>


</section>




<?php include '../includes/footer.php'; ?>