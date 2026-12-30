<?php
declare(strict_types=1);
namespace ShamCash\Data;
final class Payload {
 public static function json(array $fields): string {
  $pairs=[]; foreach($fields as $key=>$value) { $pairs[]=json_encode($key,JSON_THROW_ON_ERROR).':'.($value instanceof Amount ? $value->value : json_encode($value,JSON_THROW_ON_ERROR)); }
  return '{'.implode(',',$pairs).'}';
 }
 public static function billNo(string $value): string { if(trim($value)==='') throw new \InvalidArgumentException('billNo required.'); return $value; }
 public static function url(string $value): string { if(strlen($value)>500 || !filter_var($value,FILTER_VALIDATE_URL) || !in_array(parse_url($value,PHP_URL_SCHEME),['http','https'],true)) throw new \InvalidArgumentException('Invalid callback/redirect URL.'); return $value; }
}
