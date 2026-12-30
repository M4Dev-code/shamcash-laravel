<?php
declare(strict_types=1);
namespace ShamCash\Webhooks;
use ShamCash\Enums\BillStatus;
use ShamCash\Exceptions\InvalidToken;
final readonly class WebhookEvent {
 public function __construct(public string $billNo,public ?int $tranId,public BillStatus $status,public int $iat,public int $exp) {}
 public static function from(array $data): self {
  $status=$data['statusId']??null; $tran=$data['tranId']??null;
  if(!is_string($data['billNo']??null) || trim($data['billNo'])==='' || !in_array($status,[3,4],true) || !array_key_exists('tranId',$data) || ($status===4 && (!is_int($tran)||$tran<=0)) || ($status===3 && $tran!==null)) throw new InvalidToken('Invalid webhook event.');
  return new self($data['billNo'],$tran,BillStatus::from($status),$data['iat'],$data['exp']);
 }
 public function eventKey(): string { return hash('sha256',json_encode([$this->billNo,$this->status->value,$this->tranId],JSON_THROW_ON_ERROR)); }
}
