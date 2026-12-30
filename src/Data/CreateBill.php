<?php
declare(strict_types=1);
namespace ShamCash\Data;
use ShamCash\Enums\Currency;
final readonly class CreateBill {
 public function __construct(public string $billNo, public Amount $amount, public Currency $currency, public string $callbackUrl, public string $redirectUrl, public ?string $note=null) { Payload::billNo($billNo); Payload::url($callbackUrl); Payload::url($redirectUrl); }
 public function fields(): array { return ['billNo'=>$this->billNo,'amount'=>$this->amount,'currencyId'=>$this->currency->value,'callbackUrl'=>$this->callbackUrl,'redirectUrl'=>$this->redirectUrl,'note'=>$this->note]; }
}
