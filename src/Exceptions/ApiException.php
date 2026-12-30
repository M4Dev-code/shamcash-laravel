<?php
declare(strict_types=1);
namespace ShamCash\Exceptions;
use ShamCash\Enums\ResultCode;
final class ApiException extends GatewayException {
 public function __construct(public readonly int $result, public readonly string $gatewayMessage) { parent::__construct('ShamCash rejected request: '.$result, $result); }
 public function resultCode(): ?ResultCode { return ResultCode::tryFrom($this->result); }
}
