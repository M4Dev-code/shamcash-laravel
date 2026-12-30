<?php
declare(strict_types=1);
namespace ShamCash\Contracts;
interface Transport { public function post(string $endpoint,array $fields): array; }
