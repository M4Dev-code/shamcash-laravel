<?php
declare(strict_types=1);
namespace ShamCash\Webhooks;
use Illuminate\Http\{Request,Response};
use ShamCash\Contracts\WebhookHandler;
use ShamCash\Exceptions\InvalidToken;
final class WebhookController {
 public function __invoke(Request $request,WebhookVerifier $verifier,WebhookHandler $handler): Response {
  $token=$request->input('encData');
  if(!$request->isJson() || !is_string($token)) return response('Invalid request',400);
  try { $event=$verifier->verify($token); } catch(InvalidToken) { return response('Invalid webhook',400); }
  $handler->handle($event);
  return response('OK',200);
 }
}
