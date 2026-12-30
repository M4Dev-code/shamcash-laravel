<?php
use Illuminate\Support\Facades\Route;
use ShamCash\Webhooks\WebhookController;
Route::post(config('shamcash.webhook_path'),WebhookController::class)->name('shamcash.webhook');
