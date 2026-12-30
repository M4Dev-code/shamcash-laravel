<?php
declare(strict_types=1);
namespace ShamCash\Facades;
use Illuminate\Support\Facades\Facade;
use ShamCash\Contracts\Gateway;
final class ShamCash extends Facade { protected static function getFacadeAccessor(): string { return Gateway::class; } }
