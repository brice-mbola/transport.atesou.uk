<?php
class GpsController extends Controller {
  // L'accès est volontairement plus strict que les pages de voyages.
  protected $roles = ['convoyeur'];

  private function requireGpsRole() {
    $u = Auth::user();
    if (!$u || !in_array($u['role'], ['admin','convoyeur'], true)) {
      http_response_code(403);
      $this->render('error', ['msg' => 'Accès GPS réservé à l’administrateur et aux convoyeurs.']);
      exit;
    }
    return $u;
  }

  private function json($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }

  private function authorizedDevice(array $user, $deviceId) {
    $rows = GpsDevice::authorizedForUser($user);
    foreach ($rows as $row) if ((int)$row['id'] === (int)$deviceId) return $row;
    return null;
  }

  function index() {
    $u = $this->requireGpsRole();
    $err = '';
    if ($this->isPost() && ($u['role'] ?? '') === 'admin') {
      try {
        if (isset($_POST['deactivate'])) {
          GpsDevice::deactivate((int)$_POST['deactivate']);
        } else {
          GpsDevice::saveAssociation(
            (int)($_POST['camion_id'] ?? 0),
            $_POST['device_unique_id'] ?? '',
            $_POST['device_name'] ?? ''
          );
        }
        $this->redirect('gps/index');
      } catch (Throwable $e) { $err = $this->errMsg($e); }
    }
    $devices = GpsDevice::authorizedForUser($u);
    $traccar = [];
    try {
      foreach (GpsService::devices() as $d) {
        $traccar[(string)($d['uniqueId'] ?? '')] = [
          'id' => (int)($d['id'] ?? 0),
          'name' => (string)($d['name'] ?? ''),
          'status' => (string)($d['status'] ?? 'unknown')
        ];
      }
    } catch (Throwable $e) { error_log('GPS Traccar : '.$e->getMessage()); $err = $err ?: 'Service GPS indisponible pour le moment.'; }

    foreach ($devices as &$d) {
      $td = $traccar[(string)$d['device_unique_id']] ?? null;
      $d['traccar_id'] = $td['id'] ?? 0;
      $d['traccar_name'] = $td['name'] ?? '';
      $d['status'] = $td['status'] ?? 'unknown';
    }
    unset($d);

    $this->render('gps/index', [
      'err'=>$err, 'devices'=>$devices,
      'camions'=>($u['role']==='admin' ? Camion::actifs() : []),
      'associations'=>($u['role']==='admin' ? GpsDevice::forAdmin() : []),
      'adm'=>($u['role']==='admin')
    ]);
  }

  // Endpoint appelé par le navigateur : contrôle d'autorisation refait à chaque requête.
  function positions() {
    $u = $this->requireGpsRole();
    $id = (int)($_GET['device'] ?? 0);
    $row = $this->authorizedDevice($u, $id);
    if (!$row) { $this->json(['error'=>'Appareil non autorisé'],403); return; }
    try {
      $traccarId = 0;
      foreach (GpsService::devices() as $d) {
        if ((string)($d['uniqueId'] ?? '') === (string)$row['device_unique_id']) {
          $traccarId = (int)$d['id']; break;
        }
      }
      if (!$traccarId) { $this->json(['error'=>'Appareil absent de Traccar'],404); return; }
      $positions = GpsService::positionsForDevice($traccarId);
      $p = $positions ? end($positions) : null;
      if (!$p) { $this->json(['device'=>$id,'position'=>null]); return; }
      $this->json(['device'=>$id,'position'=>[
        'latitude'=>(float)$p['latitude'],'longitude'=>(float)$p['longitude'],
        'speed'=>round((float)($p['speed'] ?? 0)*1.852,1),   // nœuds -> km/h
        'course'=>(float)($p['course'] ?? 0),
        'fixTime'=>$p['fixTime'] ?? null,'address'=>$p['address'] ?? null
      ]]);
    } catch (Throwable $e) { error_log('GPS positions : '.$e->getMessage()); $this->json(['error'=>'Service GPS indisponible pour le moment.'],502); }
  }

  function history() {
    $u = $this->requireGpsRole();
    $id = (int)($_GET['device'] ?? 0);
    $row = $this->authorizedDevice($u, $id);
    if (!$row) { $this->json(['error'=>'Appareil non autorisé'],403); return; }
    try {
      $traccarId = 0;
      foreach (GpsService::devices() as $d) {
        if ((string)($d['uniqueId'] ?? '') === (string)$row['device_unique_id']) {
          $traccarId = (int)$d['id']; break;
        }
      }
      if (!$traccarId) { $this->json(['error'=>'Appareil absent de Traccar'],404); return; }
      $to = new DateTimeImmutable('now', new DateTimeZone('UTC'));   // Traccar attend des dates UTC
      $from = $to->modify('-7 days');
      $points = GpsService::history($traccarId, $from, $to);
      $clean = [];
      foreach ($points as $p) {
        if (!isset($p['latitude'],$p['longitude'])) continue;
        $clean[] = [
          'latitude'=>(float)$p['latitude'],'longitude'=>(float)$p['longitude'],
          'fixTime'=>$p['fixTime'] ?? null
        ];
      }
      $this->json(['device'=>$id,'from'=>$from->format('Y-m-d\TH:i:s\Z'),
                   'to'=>$to->format('Y-m-d\TH:i:s\Z'),'points'=>$clean]);
    } catch (Throwable $e) { error_log('GPS historique : '.$e->getMessage()); $this->json(['error'=>'Service GPS indisponible pour le moment.'],502); }
  }
}
