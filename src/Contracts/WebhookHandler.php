<?php
declare(strict_types=1);
namespace ShamCash\Contracts;
use ShamCash\Webhooks\WebhookEvent;
interface WebhookHandler {
 /** Return only after a durable, atomic, idempotent update or durable inbox insert. Throw on failure. */
 public function handle(WebhookEvent $event): void;
}
