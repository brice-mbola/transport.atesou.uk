<h2>Suivi GPS des camions</h2>
<?php if(!empty($err)): ?><div class="err"><?=h($err)?></div><?php endif; ?>
<?php if(!$devices): ?><div class="card">Aucun camion GPS autorisé ou associé pour le moment.</div><?php endif; ?>
<?php if($devices): ?>
<div class="card">
  <label for="gps-device">Camion :</label>
  <select id="gps-device">
    <?php foreach($devices as $d): ?>
      <option value="<?=$d['id']?>"><?=h($d['immatriculation'])?><?=!empty($d['designation'])?' — '.h($d['designation']):''?></option>
    <?php endforeach; ?>
  </select>
  <button type="button" id="gps-refresh">Actualiser</button>
  <button type="button" id="gps-history">Afficher les 7 derniers jours</button>
  <span id="gps-status" aria-live="polite">En attente…</span>
  <div id="gps-map" style="height:460px;margin-top:12px;border:1px solid #ddd;border-radius:8px"></div>
  <p><small>Actualisation automatique toutes les 30 secondes. La position dépend de la fréquence d'envoi du téléphone ou du boîtier GPS.</small></p>
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function(){
  const select=document.getElementById('gps-device');
  const status=document.getElementById('gps-status');
  const map=L.map('gps-map').setView([-18.9,47.5],6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
  let marker=null, route=null;
  const url=(action)=>'index.php?r=gps/'+action+'&device='+encodeURIComponent(select.value);
  async function loadPosition(){
    if(!select.value) return;
    status.textContent='Chargement de la position…';
    try{
      const r=await fetch(url('positions'),{credentials:'same-origin',cache:'no-store'});
      const data=await r.json();
      if(!r.ok) throw new Error(data.error||'Erreur de lecture GPS');
      if(!data.position){status.textContent='Aucune position reçue pour cet appareil.';return;}
      const p=data.position, ll=[p.latitude,p.longitude];
      if(marker) marker.setLatLng(ll); else marker=L.marker(ll).addTo(map);
      marker.bindPopup('Position reçue : '+(p.fixTime||'date inconnue')+'<br>Vitesse : '+p.speed+' km/h');
      map.setView(ll,15);
      status.textContent='Dernière position : '+(p.fixTime||'heure inconnue');
    }catch(e){status.textContent=e.message;}
  }
  async function loadHistory(){
    if(!select.value) return;
    status.textContent='Chargement de l’historique (7 jours)…';
    try{
      const r=await fetch(url('history'),{credentials:'same-origin',cache:'no-store'});
      const data=await r.json();
      if(!r.ok) throw new Error(data.error||'Erreur historique');
      const pts=(data.points||[]).map(p=>[p.latitude,p.longitude]);
      if(route) map.removeLayer(route);
      if(pts.length<2){status.textContent='Pas assez de points dans les 7 derniers jours.';return;}
      route=L.polyline(pts,{color:'#1769aa',weight:4}).addTo(map);
      map.fitBounds(route.getBounds(),{padding:[20,20]});
      status.textContent=pts.length+' points d’historique affichés.';
    }catch(e){status.textContent=e.message;}
  }
  document.getElementById('gps-refresh').addEventListener('click',loadPosition);
  document.getElementById('gps-history').addEventListener('click',loadHistory);
  select.addEventListener('change',loadPosition);
  loadPosition(); setInterval(loadPosition,30000);
})();
</script>
<?php endif; ?>

<?php if($adm): ?>
<div class="card">
  <h3>Associer un appareil Traccar à un camion</h3>
  <p>Utilise l’identifiant unique (Unique ID) visible dans Traccar. Une nouvelle association désactive automatiquement l’association active précédente du camion ou de l’appareil.</p>
  <form method="post">
    <select name="camion_id" required><option value="">— Camion —</option>
      <?php foreach($camions as $c): ?><option value="<?=$c['id']?>"><?=h($c['immatriculation'])?></option><?php endforeach; ?>
    </select>
    <input name="device_unique_id" maxlength="100" placeholder="Unique ID Traccar" required>
    <input name="device_name" maxlength="100" placeholder="Nom (facultatif)">
    <button type="submit">Enregistrer l’association</button>
  </form>
</div>
<div class="card w">
  <h3>Associations enregistrées</h3>
  <table><tr><th>Camion</th><th>Unique ID</th><th>Nom</th><th>État</th><th>Action</th></tr>
  <?php foreach($associations as $a): ?><tr>
    <td><?=h($a['immatriculation'])?></td><td><?=h($a['device_unique_id'])?></td>
    <td><?=h($a['device_name']??'')?></td><td><?=$a['actif']?'Active':'Désactivée'?></td>
    <td><?php if($a['actif']): ?><form method="post" style="display:inline"><button name="deactivate" value="<?=$a['id']?>" onclick="return confirm('Désactiver cette association ?')">Désactiver</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?>
  <?php if(!$associations): ?><tr><td colspan="5">Aucune association.</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>
