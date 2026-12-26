<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/includes/session.php';
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/db_connect.php';

$venueId=(int)($_GET['venue_id']??$_POST['venue_id']??0);
if($venueId<=0) redirect('venue.php');

$stmt=$conn->prepare("SELECT id,name,location,description,price,image FROM venues WHERE id=? AND status='Active' LIMIT 1");
$stmt->bind_param('i',$venueId);$stmt->execute();$venue=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$venue) die('Venue not available.');
if(isAdmin()) redirect('admin/dashboard.php');

$foodItems=[];
$foodCategoryOrder=['Welcome Drinks','Starters & Snacks','Main Course','Rice & Bread','Salad & Sides','Desserts','Tea & Coffee'];
$q=$conn->prepare("SELECT fi.id,fi.item_name,fi.category,fi.description,fi.price,fi.image
    FROM food_items fi WHERE fi.venue_id=? AND fi.is_available=1 ORDER BY fi.item_name");
$q->bind_param('i',$venueId);$q->execute();$r=$q->get_result();while($row=$r->fetch_assoc())$foodItems[]=$row;$q->close();
$foodGroups=[];foreach($foodCategoryOrder as $category)$foodGroups[$category]=[];
foreach($foodItems as $food){$category=trim((string)($food['category']??'Main Course'));if(!isset($foodGroups[$category]))$foodGroups[$category]=[];$foodGroups[$category][]=$food;}
$foodGroups=array_filter($foodGroups,fn($items)=>!empty($items));

$services=[];
$q=$conn->prepare("SELECT DISTINCT es.id,es.service_type,es.service_name,es.description,es.price,es.pricing_unit,es.icon
    FROM venue_services es
    WHERE es.venue_id=? AND es.is_available=1 ORDER BY es.service_type,es.service_name");
$q->bind_param('i',$venueId);$q->execute();$r=$q->get_result();while($row=$r->fetch_assoc())$services[]=$row;$q->close();
$serviceGroups=[];foreach($services as $service)$serviceGroups[$service['service_type']][]=$service;

$pending=$_SESSION['pending_booking'][$venueId]??[];
$venuePrice=(float)($venue['price']??0);
$message='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)){$message='Invalid form token. Please refresh the page and try again.';}
    else{
        $guests=max(1,(int)($_POST['guests']??1));
        $food=array_values(array_unique(array_map('intval',array_keys((array)($_POST['food']??[])))));
        $selectedServices=array_values(array_unique(array_map('intval',(array)($_POST['services']??[]))));

        $validFood=[];$q=$conn->prepare('SELECT id,price FROM food_items WHERE venue_id=? AND is_available=1');
        $q->bind_param('i',$venueId);$q->execute();$r=$q->get_result();while($x=$r->fetch_assoc())$validFood[(int)$x['id']]=(float)$x['price'];$q->close();
        $validServices=[];$q=$conn->prepare("SELECT id,price,pricing_unit FROM venue_services WHERE venue_id=? AND is_available=1");
        $q->bind_param('i',$venueId);$q->execute();$r=$q->get_result();while($x=$r->fetch_assoc())$validServices[(int)$x['id']]=['price'=>(float)$x['price'],'unit'=>strtolower(trim((string)$x['pricing_unit']))];$q->close();
        $food=array_values(array_filter($food,fn($id)=>isset($validFood[$id])));
        $selectedServices=array_values(array_filter($selectedServices,fn($id)=>isset($validServices[$id])));

        // Each selected food menu item is a one-time fixed charge, independent of guest count.
        $foodTotal=0;$serviceTotal=0;
        foreach($food as $id)$foodTotal+=$validFood[$id];
        foreach($selectedServices as $id){$svc=$validServices[$id];$perGuest=strpos($svc['unit'],'guest')!==false||strpos($svc['unit'],'person')!==false;$serviceTotal+=$svc['price']*($perGuest?$guests:1);}
        $estimate=round($venuePrice+$foodTotal+$serviceTotal,2);

        // Preserve only customization/estimate data until the user reaches Create Event after login.
        $old=$_SESSION['pending_booking'][$venueId]??[];
        $_SESSION['pending_booking'][$venueId]=[
            'venue_id'=>$venueId,'event_type'=>$old['event_type']??'','event_name'=>$old['event_name']??'',
            'event_date'=>$old['event_date']??'','start_time'=>$old['start_time']??'','end_time'=>$old['end_time']??'',
            'guests'=>$guests,'special_requirements'=>$old['special_requirements']??'',
            'food'=>$food,'services'=>$selectedServices,'venue_cost'=>$venuePrice,'food_total'=>$foodTotal,
            'service_total'=>$serviceTotal,'estimated_amount'=>$estimate,'saved_at'=>time()
        ];
        header('Location: review-estimate.php?venue_id='.$venueId);exit();
    }
}

$selectedFood=array_flip(array_map('intval',(array)($pending['food']??[])));
$selectedServices=array_flip(array_map('intval',(array)($pending['services']??[])));
$guestsValue=(int)($pending['guests']??50);if($guestsValue<1)$guestsValue=1;
$cats=[];$r=$conn->query("SELECT name FROM event_types WHERE status='Active' ORDER BY name");while($r&&$x=$r->fetch_assoc())$cats[]=$x['name'];
include __DIR__.'/includes/header.php';
?>
<section class="section booking-planner-page"><div class="container" style="max-width:1250px"><div class="booking-flow-card">
<div class="booking-flow-header"><span class="eyebrow">EventSphere Booking Planner</span><div class="planner-progress" aria-label="Booking progress"><span class="active">1</span><i></i><span>2</span><i></i><span>3</span><i></i><span>4</span></div><h2>Customize Your Event at <?=e($venue['name'])?></h2><p>Customize first. Your <strong>initial live estimation</strong> is calculated from the admin-set venue price plus your selected food and services. No login is needed until you are ready to book.</p></div>
<?php if($message):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<div class="planner-login-note"><i class="fas fa-circle-info"></i><div><strong>No login required for customization or estimation.</strong><span>Login/Register is required only after you review your estimate and want to submit the booking.</span></div></div>
<form method="POST" id="bookingPlannerForm"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="venue_id" value="<?=$venueId?>">
<div class="planner-section"><div class="section-title-compact"><h2>1. Customize / Estimate</h2><p>Select your guest count, food, decoration, photography, music and other options. Event details are completed later after login.</p></div><div class="form-grid planner-form-grid">
<div class="form-group"><label>Expected Guests *</label><input id="guestCount" type="number" name="guests" min="1" value="<?=$guestsValue?>" required><small>Food items are charged once at the displayed fixed price. Only services marked per guest/person use the guest count.</small></div>
</div>

<div class="custom-category-section food-menu-shell">
<div class="custom-category-heading"><span>🍴</span><div><h3>Wedding Food &amp; Menu</h3><p>Choose a recommended wedding menu or customize individual dishes. Each selected food item is charged once at its displayed fixed price.</p></div></div>
<div class="menu-actions"><button type="button" id="recommendedMenu" class="btn btn-primary"><i class="fas fa-star"></i> Select Recommended Wedding Menu</button><button type="button" id="clearFood" class="btn btn-outline"><i class="fas fa-rotate-left"></i> Clear Food</button></div>
<?php if($foodGroups):foreach($foodGroups as $category=>$items):?><div class="food-category-block"><div class="food-category-bar"><div><h4><?=e($category)?></h4><p><?=count($items)?> options available</p></div><span class="category-count" data-category="<?=e($category)?>">0 selected</span></div><div class="public-custom-grid"><?php foreach($items as $food):$fid=(int)$food['id'];$checked=isset($selectedFood[$fid]);?><label class="public-option-card <?=$checked?'is-selected':''?>"><input type="checkbox" class="planner-food" name="food[<?=$fid?>]" value="1" data-price="<?=e($food['price'])?>" data-category="<?=e($category)?>" data-name="<?=e($food['item_name'])?>" <?=$checked?'checked':''?>><span class="fake-check"><i class="fas fa-check"></i></span><span class="option-copy"><small><?=e($category)?></small><strong><?=e($food['item_name'])?></strong><?php if($food['description']):?><em><?=e($food['description'])?></em><?php endif;?><b>Rs. <?=number_format((float)$food['price'],2)?> <small>fixed price</small></b></span></label><?php endforeach;?></div></div><?php endforeach;else:?><div class="empty-custom">No food options are configured for this venue.</div><?php endif;?></div>
<?php foreach($serviceGroups as $type=>$items):?><div class="custom-category-section"><div class="custom-category-heading"><span>✨</span><div><h3><?=e($type)?></h3><p>Select the options you need using the checkboxes.</p></div></div><div class="public-custom-grid"><?php foreach($items as $service):$sid=(int)$service['id'];$checked=isset($selectedServices[$sid]);$unit=strtolower(trim((string)$service['pricing_unit']));$perGuest=(strpos($unit,'guest')!==false||strpos($unit,'person')!==false);?><label class="public-option-card <?=$checked?'is-selected':''?>"><input type="checkbox" class="planner-service" name="services[]" value="<?=$sid?>" data-price="<?=e($service['price'])?>" data-per-guest="<?=$perGuest?'1':'0'?>" data-type="<?=e($service['service_type'])?>" <?=$checked?'checked':''?>><span class="fake-check"><i class="fas fa-check"></i></span><span class="option-copy"><strong><?=e($service['service_name'])?></strong><?php if($service['description']):?><em><?=e($service['description'])?></em><?php endif;?><b>Rs. <?=number_format((float)$service['price'],2)?> <small><?=e($service['pricing_unit'])?></small></b></span></label><?php endforeach;?></div></div><?php endforeach;?>
</div>

<div class="planner-summary-wrap"><div class="planner-summary"><div class="summary-heading"><div><span class="eyebrow">Initial live estimation</span><h3>Estimated Event Cost</h3></div><i class="fas fa-calculator"></i></div><div class="summary-line"><span>Venue Cost</span><strong>Rs. <span id="venueTotal"><?=number_format($venuePrice,2,'.','')?></span></strong></div><div class="summary-line"><span>Food</span><strong>Rs. <span id="foodTotal">0.00</span></strong></div><div class="summary-line"><span>Decoration</span><strong>Rs. <span id="decorationTotal">0.00</span></strong></div><div class="summary-line"><span>Photography</span><strong>Rs. <span id="photographyTotal">0.00</span></strong></div><div class="summary-line"><span>Music</span><strong>Rs. <span id="musicTotal">0.00</span></strong></div><div class="summary-line"><span>Other Options</span><strong>Rs. <span id="otherTotal">0.00</span></strong></div><div class="summary-grand"><span>INITIAL ESTIMATED TOTAL</span><strong>Rs. <span id="grandTotal">0.00</span></strong></div><p class="estimate-note">This estimate is generated before login. Admin will review the submitted booking and set the final amount later.</p></div><div class="planner-actions"><a href="venue-details.php?id=<?=$venueId?>" class="btn btn-outline">Back to Venue</a><button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-eye"></i> Review Estimate</button></div></div>
<div class="mobile-estimate-bar"><div><small>Live estimate</small><strong>Rs. <span id="mobileGrandTotal">0.00</span></strong></div><button type="submit" form="bookingPlannerForm" class="btn btn-primary"><i class="fas fa-arrow-right"></i> Review</button></div>
</form></div></div></section>
<style>
.booking-planner-page{background:#f8fafc}.planner-section{margin-top:28px;padding:26px;border:1px solid #e5e7eb;border-radius:18px;background:#fff}.planner-login-note{display:flex;gap:12px;align-items:flex-start;padding:16px 18px;margin:20px 0;background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;color:#1e3a8a}.planner-login-note i{font-size:20px;margin-top:2px}.planner-login-note div{display:flex;flex-direction:column;gap:3px}.planner-login-note span{font-size:14px;color:#475569}.custom-category-section{margin-top:28px}.food-menu-shell{border-top:1px solid #e5e7eb;padding-top:24px}.menu-actions{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 18px}.food-category-block{margin:18px 0 28px}.food-category-bar{display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:2px solid #eef2f7}.food-category-bar h4{margin:0;font-size:18px}.food-category-bar p{margin:3px 0 0;color:#64748b;font-size:13px}.category-count{background:#ecfdf5;color:#047857;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:700}.custom-category-heading{display:flex;gap:12px;align-items:center;margin-bottom:14px}.custom-category-heading>span{font-size:28px}.custom-category-heading h3{margin:0}.custom-category-heading p{margin:3px 0 0;color:#64748b;font-size:14px}.public-custom-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:14px}.public-option-card{position:relative;display:flex;min-height:118px;gap:10px;align-items:flex-start;border:1px solid #e2e8f0;border-radius:15px;padding:16px;background:#fff;cursor:pointer;transition:.2s}.public-option-card:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(15,23,42,.08)}.public-option-card.is-selected{border-color:#0f9d8e;box-shadow:0 0 0 2px rgba(15,157,142,.12)}.public-option-card>input{position:absolute;opacity:0;pointer-events:none}.fake-check{width:23px;height:23px;border:2px solid #94a3b8;border-radius:6px;display:grid;place-items:center;flex:0 0 23px;margin-top:2px}.fake-check i{display:none;font-size:12px;color:#fff}.public-option-card.is-selected .fake-check{background:#0f9d8e;border-color:#0f9d8e}.public-option-card.is-selected .fake-check i{display:block}.option-copy{display:flex;flex-direction:column;gap:4px}.option-copy>small{text-transform:uppercase;color:#0f9d8e;font-weight:700;font-size:11px}.option-copy strong{font-size:16px}.option-copy em{font-style:normal;color:#64748b;font-size:13px;line-height:1.45}.option-copy b{font-size:14px;margin-top:3px}.option-copy b small{font-weight:500;color:#64748b}.planner-summary-wrap{margin-top:28px;display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,430px);gap:22px;align-items:end}.planner-summary{background:#fff;border:1px solid #dbeafe;border-radius:18px;padding:22px;box-shadow:0 10px 28px rgba(15,23,42,.06)}.summary-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.summary-heading h3{margin:3px 0 0}.summary-heading>i{font-size:28px;color:#0f9d8e}.summary-line{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9}.summary-grand{display:flex;justify-content:space-between;gap:20px;padding:16px 0 5px;font-size:20px}.summary-grand strong{font-size:25px;color:#0f766e}.estimate-note{margin:8px 0 0;color:#64748b;font-size:12px;line-height:1.5}.planner-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}.empty-custom{padding:18px;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b}@media(max-width:800px){.planner-summary-wrap{grid-template-columns:1fr}.planner-actions{justify-content:stretch}.planner-actions .btn{flex:1}}

.planner-progress{display:flex;align-items:center;gap:8px;margin:0 0 18px}.planner-progress span{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#e2e8f0;color:#64748b;font-size:12px;font-weight:700}.planner-progress span.active{background:#2563eb;color:#fff}.planner-progress i{height:2px;width:36px;background:#e2e8f0}.booking-flow-header{padding:4px 0 20px}.planner-section{box-shadow:0 8px 28px rgba(15,23,42,.035)}.form-grid input,.form-grid select,.form-group textarea{border-radius:12px!important;border-color:#dbe3ef!important}.mobile-estimate-bar{display:none}
@media(max-width:768px){.booking-flow-header h2{font-size:24px;line-height:1.25}.booking-flow-header p{font-size:14px;line-height:1.65}.planner-section{padding:18px 14px;border-radius:16px;margin-top:16px}.planner-login-note{padding:14px;margin:14px 0;font-size:13px}.planner-form-grid{grid-template-columns:1fr!important;gap:12px}.form-group{margin-bottom:4px}.custom-category-section{margin-top:22px}.custom-category-heading{align-items:flex-start}.custom-category-heading>span{font-size:24px}.custom-category-heading h3{font-size:19px}.menu-actions{display:grid;grid-template-columns:1fr 1fr}.menu-actions .btn{font-size:12px;padding:0 8px}.food-category-block{margin:16px 0 22px}.food-category-bar{position:sticky;top:64px;background:#fff;z-index:5;padding:10px 0}.food-category-bar h4{font-size:16px}.public-custom-grid{grid-template-columns:1fr;gap:10px}.public-option-card{min-height:98px;padding:13px;border-radius:14px}.public-option-card:hover{transform:none}.option-copy strong{font-size:15px}.option-copy em{font-size:12px}.planner-summary-wrap{margin-top:18px}.planner-summary{padding:16px;border-radius:16px}.summary-heading>i{font-size:22px}.summary-line{padding:9px 0;font-size:14px}.summary-grand{font-size:16px}.summary-grand strong{font-size:21px}.planner-actions{display:none}.mobile-estimate-bar{position:sticky;bottom:76px;z-index:30;display:flex;align-items:center;justify-content:space-between;gap:12px;background:rgba(255,255,255,.98);backdrop-filter:blur(12px);border:1px solid #bfdbfe;box-shadow:0 10px 28px rgba(15,23,42,.14);border-radius:16px;padding:10px 12px;margin-top:14px}.mobile-estimate-bar small{display:block;color:#64748b;font-size:11px}.mobile-estimate-bar strong{display:block;color:#0f766e;font-size:17px}.mobile-estimate-bar .btn{min-height:44px;padding:0 15px}.planner-progress{margin-bottom:14px}.planner-progress i{width:24px}.estimate-note{font-size:11px}}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const guests=document.getElementById('guestCount'),venue=<?=json_encode($venuePrice)?>,foodTotal=document.getElementById('foodTotal'),decorationTotal=document.getElementById('decorationTotal'),photographyTotal=document.getElementById('photographyTotal'),musicTotal=document.getElementById('musicTotal'),otherTotal=document.getElementById('otherTotal'),grandTotal=document.getElementById('grandTotal');
 const money=n=>Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
 const recommended=['Welcome Juice','Chicken Momo','Chicken Sekuwa','Paneer Tikka','Chicken Curry','Paneer Curry','Dal','Steamed Rice','Chicken Biryani','Green Salad','Raita','Gulab Jamun','Ice Cream'];
 function recalc(){let food=0,services=0,decoration=0,photography=0,music=0,other=0,g=Math.max(1,parseInt(guests.value||'1',10)),counts={};
  document.querySelectorAll('.planner-food').forEach(c=>{if(c.checked){food+=(parseFloat(c.dataset.price)||0);counts[c.dataset.category]=(counts[c.dataset.category]||0)+1;}c.closest('.public-option-card').classList.toggle('is-selected',c.checked)});
  document.querySelectorAll('.planner-service').forEach(c=>{if(c.checked){const v=(parseFloat(c.dataset.price)||0)*(c.dataset.perGuest==='1'?g:1);services+=v;const type=(c.dataset.type||'').toLowerCase();if(type.includes('decoration'))decoration+=v;else if(type.includes('photography'))photography+=v;else if(type.includes('music')||type.includes('sound'))music+=v;else other+=v;}c.closest('.public-option-card').classList.toggle('is-selected',c.checked)});
  foodTotal.textContent=money(food);decorationTotal.textContent=money(decoration);photographyTotal.textContent=money(photography);musicTotal.textContent=money(music);otherTotal.textContent=money(other);grandTotal.textContent=money(venue+food+services);const mg=document.getElementById('mobileGrandTotal');if(mg)mg.textContent=money(venue+food+services);
  document.querySelectorAll('.category-count').forEach(el=>{const n=counts[el.dataset.category]||0;el.textContent=n+' selected'});
 }
 document.querySelectorAll('.planner-food,.planner-service').forEach(c=>c.addEventListener('change',recalc));guests.addEventListener('input',recalc);
 const rec=document.getElementById('recommendedMenu');if(rec)rec.addEventListener('click',()=>{document.querySelectorAll('.planner-food').forEach(c=>{c.checked=recommended.includes(c.dataset.name)});recalc()});
 const clear=document.getElementById('clearFood');if(clear)clear.addEventListener('click',()=>{document.querySelectorAll('.planner-food').forEach(c=>c.checked=false);recalc()});
 recalc();
});
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
