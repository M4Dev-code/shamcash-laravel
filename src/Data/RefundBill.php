<?php
declare(strict_types=1);
namespace ShamCash\Data;
final readonly class RefundBill {
 public function __construct(public string $billNo,public Amount $amount,public string $idempotencyKey,public ?string $note=null) { Payload::billNo($billNo); if(strlen($idempotencyKey)<10 || strlen($idempotencyKey)>100) throw new \InvalidArgumentException('Idempotency key length: 10–100.'); }
 public function fields(): array { return ['billNo'=>$this->billNo,'amount'=>$this->amount,'idempotencyKey'=>$this->idempotencyKey,'note'=>$this->note]; }
}
