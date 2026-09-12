<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/includes/session.php';
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/db_connect.php';
require_login('login.php');

$venueId=(int)($_GET['venue_id']??$_POST['venue_id']??0);
if($venueId<=0) redirect('venue.php');
$pending=$_SESSION['pending_booking'][$venueId]??null;
if(!$pending) redirect('booking.php?venue_id='.$venueId);

$stmt=$conn->prepare("SELECT id,name,location,price,image FROM venues WHERE id=? AND status='Active' LIMIT 1");
$stmt->bind_param('i',$venueId);$stmt->execute();$venue=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$venue) die('Venue not available.');

$cats=[];$r=$conn->query("SELECT name FROM event_types WHERE status='Active' ORDER BY name");
while($r&&$x=$r->fetch_assoc())$cats[]=$x['name'];
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)){
        $message='Invalid form token. Please refresh the page and try again.';
    } else {
        $eventName=trim($_POST['event_name']??'');
        $eventType=trim($_POST['event_type']??'');
        $date=trim($_POST['event_date']??'');
        $start=trim($_POST['start_time']??'');
        $end=trim($_POST['end_time']??'');
        $guests=max(1,(int)($_POST['guests']??1));
        $special=trim($_POST['special_requirements']??'');
        if(!$eventName||!$eventType||!$date||!$start||!$end){$message='Please complete all required event details.';}
        elseif(strtotime($date)<strtotime(date('Y-m-d'))){$message='Please choose a future event date.';}
        elseif(strtotime($end)<=strtotime($start)){$message='End time must be later than start time.';}
        else{
            // Recalculate the estimate if guest count changes on the Create Event step.
            $foodIds=array_values(array_unique(array_map('intval',(array)($pending['food']??[]))));
            $serviceIds=array_values(array_unique(array_map('intval',(array)($pending['services']??[]))));
            $foodTotal=0;$serviceTotal=0;
            if($foodIds){
                $ph=implode(',',array_fill(0,count($foodIds),'?'));$q=$conn->prepare("SELECT id,price FROM food_items WHERE venue_id=? AND is_available=1 AND id IN ($ph)");
                $params=array_merge([$venueId],$foodIds);$q->bind_param('i'.str_repeat('i',count($foodIds)),...$params);$q->execute();$rr=$q->get_result();while($row=$rr->fetch_assoc())$foodTotal+=(float)$row['price']*$guests;$q->close();
            }
            if($serviceIds){
                $ph=implode(',',array_fill(0,count($serviceIds),'?'));$q=$conn->prepare("SELECT id,price,pricing_unit FROM venue_services WHERE venue_id=? AND is_available=1 AND id IN ($ph)");
                $params=array_merge([$venueId],$serviceIds);$q->bind_param('i'.str_repeat('i',count($serviceIds)),...$params);$q->execute();$rr=$q->get_result();while($row=$rr->fetch_assoc()){ $unit=strtolower((string)$row['pricing_unit']);$serviceTotal+=(float)$row['price']*((strpos($unit,'guest')!==false||strpos($unit,'person')!==false)?$guests:1); }$q->close();
            }
            $pending['event_name']=$eventName;
            $pending['event_type']=$eventType;
            $pending['event_date']=$date;
            $pending['start_time']=$start;
            $pending['end_time']=$end;
            $pending['guests']=$guests;
            $pending['special_requirements']=$special;
            $pending['food_total']=$foodTotal;
            $pending['service_total']=$serviceTotal;
            $pending['venue_cost']=(float)$venue['price'];
            $pending['estimated_amount']=round((float)$venue['price']+$foodTotal+$serviceTotal,2);
            $_SESSION['pending_booking'][$venueId]=$pending;
            redirect('submit-booking.php?venue_id='.$venueId);
        }
    }
}

include __DIR__.'/includes/header.php';
?>
<section class="section">
  <div class="container" style="max-width:900px">
    <div class="booking-flow-card">
      <div class="booking-flow-header">
        <span class="eyebrow">Step 7 — Create Event</span>
        <h2>Create Your Event</h2>
        <p>Your venue, customization choices, food selections and reviewed estimate are already saved. Complete the actual event details before booking.</p>
      </div>
      <?php if($message): ?><div class="alert alert-danger"><?=e($message)?></div><?php endif; ?>
      <div class="form-card" style="margin-bottom:18px;">
        <h3>Selected Venue</h3>
        <p style="margin:6px 0 0"><strong><?=e($venue['name'])?></strong> — <?=e($venue['location'])?></p>
      </div>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="venue_id" value="<?=$venueId?>">
        <div class="form-grid">
          <div class="form-group"><label>Event Name *</label><input name="event_name" required value="<?=e($pending['event_name']??'')?>" placeholder="e.g. Ramesh &amp; Sita Wedding"></div>
          <div class="form-group"><label>Event Type *</label><select name="event_type" required><option value="">Select event type</option><?php foreach($cats as $c):?><option value="<?=e($c)?>" <?=($pending['event_type']??'')===$c?'selected':''?>><?=e($c)?></option><?php endforeach;?></select></div>
          <div class="form-group"><label>Date *</label><input type="date" name="event_date" min="<?=date('Y-m-d')?>" value="<?=e($pending['event_date']??'')?>" required></div>
          <div class="form-group"><label>Guest Count *</label><input type="number" min="1" name="guests" value="<?=max(1,(int)($pending['guests']??1))?>" required></div>
          <div class="form-group"><label>Start Time *</label><input type="time" name="start_time" value="<?=e($pending['start_time']??'')?>" required></div>
          <div class="form-group"><label>End Time *</label><input type="time" name="end_time" value="<?=e($pending['end_time']??'')?>" required></div>
        </div>
        <div class="form-group"><label>Event Requirements / Special Requests</label><textarea name="special_requirements" rows="5" placeholder="Stage, menu preferences, special arrangements, etc."><?=e($pending['special_requirements']??'')?></textarea></div>
        <div class="planner-summary-wrap" style="margin-top:20px;">
          <div class="planner-summary">
            <div class="summary-heading"><div><span class="eyebrow">Estimate carried forward</span><h3>Ready to Book</h3></div><i class="fas fa-calendar-check"></i></div>
            <div class="summary-line"><span>Venue</span><strong><?=e($venue['name'])?></strong></div>
            <div class="summary-line"><span>Estimated Total</span><strong>Rs. <?=number_format((float)($pending['estimated_amount']??0),2)?></strong></div>
            <p class="estimate-note">The admin will review the booking and set the final amount before payment.</p>
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;gap:10px;margin-top:20px;flex-wrap:wrap;">
          <a href="review-estimate.php?venue_id=<?=$venueId?>" class="btn btn-outline">Back to Review</a>
          <button type="submit" class="btn btn-primary btn-lg">Continue to Book Selected Venue <i class="fas fa-arrow-right"></i></button>
        </div>
      </form>
    </div>
  </div>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>
