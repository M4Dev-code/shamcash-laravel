<?php
declare(strict_types=1);
namespace ShamCash\Data;
final readonly class TransactionQuery {
 public function __construct(public ?string $fromDate=null,public ?string $toDate=null,public int $afterTranId=0,public int $limit=500) {
  foreach([$fromDate,$toDate] as $date) if($date!==null && (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$date,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]))) throw new \InvalidArgumentException('Invalid date.');
  if($afterTranId<0 || $limit<10 || $limit>2500 || ($fromDate!==null && $toDate!==null && $fromDate>$toDate)) throw new \InvalidArgumentException('Invalid transaction query.');
 }
 public function fields(): array { return get_object_vars($this); }
 public function after(int $cursor): self { return new self($this->fromDate,$this->toDate,$cursor,$this->limit); }
}
