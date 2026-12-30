<?php
declare(strict_types=1);
namespace ShamCash\Security;
use ShamCash\Exceptions\InvalidToken;
final class Jwe {
 private readonly string $key;
 public function __construct(#[\SensitiveParameter] string $secret, private readonly int $ttl = 300, private readonly int $clockSkew = 30) {
  $key = base64_decode($secret, true);
  if ($key === false || strlen($key) !== 32 || $ttl < 1 || $ttl > 300 || $clockSkew < 0 || $clockSkew > 60) throw new \InvalidArgumentException('Invalid JWE configuration.');
  $this->key = $key;
 }
 public static function encode(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
 private static function decode(string $s): string {
  if (!preg_match('/^[A-Za-z0-9_-]+$/D', $s)) throw new InvalidToken('Invalid JWE encoding.');
  $raw = base64_decode(strtr($s, '-_', '+/'), true);
  if ($raw === false || self::encode($raw) !== $s) throw new InvalidToken('Invalid JWE encoding.');
  return $raw;
 }
 public function encrypt(array $payload, ?int $now = null): string { return $this->encryptJson(json_encode($payload, JSON_THROW_ON_ERROR), $now); }
 public function encryptJson(string $json, ?int $now = null): string {
  // Preserve exact decimal numeric lexemes supplied by the request serializer.
  $object = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
  if (!$object instanceof \stdClass || property_exists($object,'iat') || property_exists($object,'exp')) throw new \InvalidArgumentException('Expected object without reserved claims.');
  $now ??= time(); $json = trim($json); $prefix = rtrim(substr($json,0,-1));
  $plain = $prefix.(count((array)$object) ? ',' : '').'"iat":'.$now.',"exp":'.($now+$this->ttl).'}';
  $header = self::encode('{"alg":"dir","enc":"A256GCM","cty":"json"}'); $iv = random_bytes(12); $tag = '';
  $cipher = openssl_encrypt($plain,'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,$iv,$tag,$header,16);
  if ($cipher === false) throw new InvalidToken('Encryption failed.');
  return $header.'..'.self::encode($iv).'.'.self::encode($cipher).'.'.self::encode($tag);
 }
 public function decrypt(#[\SensitiveParameter] string $token, ?int $now = null): array {
  if (strlen($token)>65536) throw new InvalidToken('Token too large.');
  $parts = explode('.', $token);
  if (count($parts)!==5 || $parts[1]!=='') throw new InvalidToken('Invalid compact JWE.');
  [$h,,$iv,$cipher,$tag]=$parts;
  try { $header=json_decode(self::decode($h),true,512,JSON_THROW_ON_ERROR); } catch (\JsonException) { throw new InvalidToken('Invalid header.'); }
  if (!is_array($header) || count($header)!==3 || ($header['alg']??null)!=='dir' || ($header['enc']??null)!=='A256GCM' || ($header['cty']??null)!=='json') throw new InvalidToken('Unsupported JWE header.');
  $iv=self::decode($iv); $tag=self::decode($tag);
  if (strlen($iv)!==12 || strlen($tag)!==16) throw new InvalidToken('Invalid IV or tag.');
  $plain=openssl_decrypt(self::decode($cipher),'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,$iv,$tag,$h);
  if ($plain===false) throw new InvalidToken('Authentication failed.');
  try { $data=json_decode($plain,true,512,JSON_THROW_ON_ERROR|JSON_BIGINT_AS_STRING); } catch (\JsonException) { throw new InvalidToken('Invalid payload.'); }
  $now ??= time();
  if (!is_array($data) || !is_int($data['iat']??null) || !is_int($data['exp']??null) || $data['exp']<$now || $data['iat']>$now+$this->clockSkew || $data['exp']<=$data['iat'] || $data['exp']-$data['iat']>300) throw new InvalidToken('Invalid or expired time claims.');
  return $data;
 }
}
