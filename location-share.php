<?php
$layout='user'; $pageTitle='Private Location Sharing'; $activeNav='my-claims';
require_once __DIR__.'/../includes/auth-check.php';
$uid=(int)$_SESSION['user_id']; $claimId=(int)($_GET['claim_id']??0);
$q=db()->prepare("SELECT c.*, i.item_name, i.user_id AS owner_id, u.full_name AS owner_name, cu.full_name AS claimant_name FROM claims c JOIN items i ON i.item_id=c.item_id JOIN users u ON u.user_id=i.user_id JOIN users cu ON cu.user_id=c.claimant_id WHERE c.claim_id=? AND c.status='approved'");
$q->execute([$claimId]); $c=$q->fetch();
if(!$c || !in_array($uid,[(int)$c['owner_id'],(int)$c['claimant_id']],true)){http_response_code(403);include __DIR__.'/../403.php';exit;}
$isOwner=$uid===(int)$c['owner_id'];
$q=db()->prepare('SELECT * FROM claim_location_shares WHERE claim_id=?');$q->execute([$claimId]);$share=$q->fetch();
if($share && (strtotime($share['expires_at'])<time() || !$share['is_active'])) $share=null;
include __DIR__.'/../includes/header.php';
?>
<div class="page-head"><div><h1><i class="fa-solid fa-location-dot me-2"></i>Private live location</h1><p>For approved claim #<?= $claimId ?> — <?=e($c['item_name'])?></p></div><a class="btn btn-light" href="<?=url($isOwner?'user/item-claims.php?id='.(int)$c['item_id']:'user/my-claims.php')?>">Back</a></div>
<div class="fi-card card-pad">
<div class="alert alert-info small">Location is private and visible only to the finder and the approved claimant. Sharing is optional, expires after 60 minutes, and can be stopped at any time. Allow location access only when you are comfortable sharing it.</div>
<?php if($isOwner): ?>
<h2 class="h5">Share your location</h2><p class="text-muted small">Press Start and allow your browser to access your location. Keep this page open while sharing.</p>
<button class="btn btn-fi" id="startShare" <?=($share?'disabled':'')?>><i class="fa-solid fa-location-crosshairs me-1"></i>Start live location sharing</button> <button class="btn btn-outline-danger" id="stopShare" <?=(!$share?'disabled':'')?>><i class="fa-solid fa-stop me-1"></i>Stop sharing</button>
<div id="shareStatus" class="small mt-3" aria-live="polite"><?= $share?'Your location share is active.':'Location is not being shared.' ?></div>
<?php else: ?>
<h2 class="h5">Finder's location</h2><p id="locationStatus" class="text-muted small"><?= $share?'Waiting for the finder’s latest GPS position…':'The finder has not started sharing their location yet.' ?></p>
<div id="locationResult" class="<?= $share?'':'d-none' ?>"></div>
<?php endif; ?>
<div class="small text-muted mt-3">Tip: Location sharing requires HTTPS or localhost and your permission. If unavailable, contact the finder through the app to arrange a safe campus handover.</div>
</div>
<script>
(()=>{const base=document.body.dataset.base, csrf=document.body.dataset.csrf, id=<?= $claimId ?>, owner=<?= $isOwner?'true':'false' ?>;let watch=null;
async function send(action,coords){const r=await fetch(base+'/actions/location-share.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({action,claim_id:id,...(coords||{})})});return r.json()}
if(owner){const start=document.getElementById('startShare'),stop=document.getElementById('stopShare'),status=document.getElementById('shareStatus');start?.addEventListener('click',()=>{if(!navigator.geolocation){status.textContent='Geolocation is not supported by this browser.';return;}status.textContent='Requesting location permission…';watch=navigator.geolocation.watchPosition(async pos=>{try{const d=await send('update',{latitude:pos.coords.latitude,longitude:pos.coords.longitude,accuracy:pos.coords.accuracy});if(!d.ok)throw Error(d.error);status.textContent='Live location is being shared. It will expire automatically in 60 minutes.';start.disabled=true;stop.disabled=false;}catch(e){status.textContent=e.message;}},err=>{status.textContent='Could not access location: '+err.message;},{enableHighAccuracy:true,maximumAge:5000,timeout:15000});});stop?.addEventListener('click',async()=>{if(watch!==null)navigator.geolocation.clearWatch(watch);watch=null;try{await send('stop');status.textContent='Location sharing stopped.';start.disabled=false;stop.disabled=true;}catch(e){status.textContent='Could not stop sharing. Please refresh and try again.';}});}
else{const status=document.getElementById('locationStatus'),out=document.getElementById('locationResult');async function poll(){try{const r=await fetch(base+'/actions/location-share.php?claim_id='+id,{cache:'no-store'});const d=await r.json();if(d.ok&&d.shared){status.textContent='Finder location updated: '+d.updated_at;out.classList.remove('d-none');out.innerHTML='<p><strong>Accuracy:</strong> '+Math.round(d.accuracy||0)+' m</p><a class="btn btn-fi" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(d.latitude+','+d.longitude)+'"><i class="fa-solid fa-diamond-turn-right me-1"></i>Get directions in Google Maps</a>';}else{status.textContent='The finder is not currently sharing a location.';out.classList.add('d-none');}}catch(e){status.textContent='Unable to refresh location right now.';}}poll();setInterval(poll,10000);}
})();
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
