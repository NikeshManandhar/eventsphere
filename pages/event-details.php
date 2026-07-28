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

    $_SESSION['error'] = "Event not found.";
    header("Location: events.php");
    exit();

}


$event = $result->fetch_assoc();

$stmt->close();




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

ORDER BY category, food_name

");


if(!$foodStmt){
    die("Food query failed: " . $conn->error);
}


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
<?= htmlspecialchars($event['venue'] ?? 'N/A') ?>
</p>



<p>
<strong>Location:</strong>
<?= htmlspecialchars($event['location'] ?? 'N/A') ?>
</p>




<p>

<strong>Date:</strong>

<?= !empty($event['event_date']) 
? date("d M Y", strtotime($event['event_date'])) 
: 'N/A' ?>

</p>




<p>

<strong>Time:</strong>

<?= !empty($event['event_time']) 
? date("h:i A", strtotime($event['event_time'])) 
: 'N/A' ?>

</p>




<p>

<strong>Ticket Price:</strong>

<?= $event['price'] !== null 
? "Rs. ".number_format($event['price'],2) 
: "N/A" ?>

</p>





<?php if(!empty($event['venue_cost'])): ?>

<p>

<strong>Venue Cost:</strong>

Rs. <?= number_format($event['venue_cost'],2) ?>

</p>

<?php endif; ?>





<p>

<strong>Capacity:</strong>

<?= !empty($event['capacity']) 
? htmlspecialchars($event['capacity']) 
: 'N/A' ?>

</p>





<p>

<strong>Status:</strong>

<?= !empty($event['status']) 
? htmlspecialchars($event['status']) 
: 'N/A' ?>

</p>






<h3>Description</h3>

<hr>



<p>

<?= !empty($event['description']) 

? nl2br(htmlspecialchars($event['description'])) 

: "No description available." ?>

</p>






<!-- =========================
      FOOD MENU
========================= -->


<h2>
🍽 Food Menu
</h2>





<?php if($foodItems->num_rows > 0): ?>


<div class="food-grid">



<?php while($food=$foodItems->fetch_assoc()): ?>



<div class="food-card">



<?php

$foodImage="../assets/images/default-food.png";


if(
!empty($food['image']) &&
file_exists("../uploads/food-images/".$food['image'])
){

    $foodImage="../uploads/food-images/".$food['image'];

}

elseif(
!empty($food['image']) &&
file_exists("../assets/images/food/".$food['image'])
){

    $foodImage="../assets/images/food/".$food['image'];

}

?>





<div class="food-thumb">

<img

src="<?= htmlspecialchars($foodImage) ?>"

alt="<?= htmlspecialchars($food['food_name']) ?>"

>

</div>






<div class="food-content">


<div class="food-header">


<h3>

<?= htmlspecialchars($food['food_name']) ?>

</h3>



<span class="food-price">

Rs. <?= number_format($food['price'],2) ?>

</span>


</div>





<p>

<?= !empty($food['description'])

? nl2br(htmlspecialchars($food['description']))

: "No description available." ?>

</p>





<div class="food-meta">


<span>

<i class="fas fa-tag"></i>

<?= htmlspecialchars($food['category']) ?>

</span>


</div>



</div>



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




<a

href="menu.php?event_id=<?= $event['id'] ?>"

class="btn btn-outline"

>

View Full Menu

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




<?php

$foodStmt->close();
$conn->close();

include '../includes/footer.php';

?>