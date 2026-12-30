<?php
declare(strict_types=1);
namespace ShamCash\Webhooks;
use ShamCash\Security\Jwe;
final readonly class WebhookVerifier {
 public function __construct(private Jwe $jwe) {}
 public function verify(#[\SensitiveParameter] string $token): WebhookEvent { return WebhookEvent::from($this->jwe->decrypt($token)); }
}
