<?php
declare(strict_types=1);
namespace ShamCash\Exceptions;
final class TransportException extends GatewayException {
 public function __construct(public readonly ?int $httpStatus = null) { parent::__construct('ShamCash transport failure; outcome may be unknown.'); }
}
