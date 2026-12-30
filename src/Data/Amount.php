<?php
declare(strict_types=1);
namespace ShamCash\Data;
final readonly class Amount {
 public string $value;
 public function __construct(string $value) {
  if (!preg_match('/^(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?$/D',$value) || !preg_match('/[1-9]/',$value)) throw new \InvalidArgumentException('Amount must be positive DECIMAL(18,2).');
  [$whole,$fraction]=array_pad(explode('.',$value),2,''); $this->value=$whole.'.'.str_pad($fraction,2,'0');
 }
}
