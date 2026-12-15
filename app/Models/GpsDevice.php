<?php
/**
 * Liaison locale entre un camion Transport et un appareil Traccar.
 * Les positions et historiques restent exclusivement dans Traccar.
 */
class GpsDevice {
  static function forAdmin() {
    return Database::all(
      "SELECT g.id,g.camion_id,g.device_unique_id,g.device_name,g.actif,g.cree_le,
              c.immatriculation,c.designation
       FROM transport_gps_devices g
       JOIN transport_camions c ON c.id=g.camion_id
       ORDER BY c.immatriculation,g.id DESC"
    );
  }

  static function authorizedForUser(array $user) {
    if (($user['role'] ?? '') === 'admin') {
      return Database::all(
        "SELECT g.id,g.camion_id,g.device_unique_id,g.device_name,
                c.immatriculation,c.designation
         FROM transport_gps_devices g
         JOIN transport_camions c ON c.id=g.camion_id
         WHERE g.actif=1 AND c.actif=1
         ORDER BY c.immatriculation"
      );
    }
    if (($user['role'] ?? '') !== 'convoyeur') return [];
    return Database::all(
      "SELECT DISTINCT g.id,g.camion_id,g.device_unique_id,g.device_name,
              c.immatriculation,c.designation
       FROM transport_gps_devices g
       JOIN transport_camions c ON c.id=g.camion_id
       JOIN transport_voyages v ON v.camion_id=g.camion_id
       WHERE g.actif=1 AND c.actif=1
         AND v.convoyeur_id=? AND v.date=CURDATE()
         AND v.statut IN ('brouillon','valide')
       ORDER BY c.immatriculation",
      [(int)$user['id']]
    );
  }

  static function saveAssociation($camionId, $uniqueId, $name = null) {
    $camionId = (int)$camionId;
    $uniqueId = trim((string)$uniqueId);
    $name = trim((string)$name);
    if ($camionId < 1 || $uniqueId === '' || mb_strlen($uniqueId) > 100)
      throw new InvalidArgumentException('Camion et identifiant unique Traccar obligatoires.');
    if (mb_strlen($name) > 100) throw new InvalidArgumentException('Nom appareil trop long.');
    $truck = Database::val('SELECT id FROM transport_camions WHERE id=?', [$camionId]);
    if (!$truck) throw new InvalidArgumentException('Camion introuvable.');
    Database::tx(function() use ($camionId,$uniqueId,$name) {
      Database::run(
        'UPDATE transport_gps_devices SET actif=0 WHERE actif=1 AND (camion_id=? OR device_unique_id=?)',
        [$camionId,$uniqueId]
      );
      Database::run(
        'INSERT INTO transport_gps_devices(camion_id,device_unique_id,device_name,actif)
         VALUES(?,?,?,1)',
        [$camionId,$uniqueId,$name !== '' ? $name : null]
      );
    });
  }

  static function deactivate($id) {
    Database::run('UPDATE transport_gps_devices SET actif=0 WHERE id=? AND actif=1', [(int)$id]);
  }
}
