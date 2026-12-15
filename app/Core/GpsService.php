<?php
/**
 * Client HTTP Traccar côté serveur.
 * Configuration obligatoire via variables d'environnement :
 * TRACCAR_API_URL (ex. http://traccar-server:8082)
 * TRACCAR_API_USER / TRACCAR_API_PASSWORD (compte API dédié)
 */
class GpsService {
  private static function config($key) {
    $v = getenv($key);
    if ($v === false || trim($v) === '') throw new RuntimeException("Configuration Traccar manquante : ".$key);
    return rtrim(trim($v), '/');
  }

  private static function request($path, $query = []) {
    if (!function_exists('curl_init')) throw new RuntimeException('Extension PHP cURL indisponible');
    $base = self::config('TRACCAR_API_URL');
    $url = $base.'/api/'.ltrim($path, '/');
    if ($query) $url .= '?'.http_build_query($query);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => 5,
      CURLOPT_TIMEOUT => 12,
      CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
      CURLOPT_USERPWD => self::config('TRACCAR_API_USER').':'.self::config('TRACCAR_API_PASSWORD'),
      CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) throw new RuntimeException('Connexion au service GPS impossible');
    if ($code === 401 || $code === 403) throw new RuntimeException('Authentification API Traccar refusée');
    if ($code < 200 || $code >= 300) throw new RuntimeException('Réponse API Traccar inattendue (HTTP '.$code.')');
    $data = json_decode($body, true);
    if (!is_array($data)) throw new RuntimeException('Réponse JSON Traccar invalide');
    return $data;
  }

  static function devices() { return self::request('devices'); }

  static function positionsForDevice($deviceId) {
    return self::request('positions', ['deviceId' => (int)$deviceId]);
  }

  static function history($deviceId, DateTimeImmutable $from, DateTimeImmutable $to) {
    return self::request('reports/route', [
      'deviceId' => (int)$deviceId,
      'from' => $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
      'to' => $to->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
    ]);
  }
}
