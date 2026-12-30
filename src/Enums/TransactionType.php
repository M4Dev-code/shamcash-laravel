<?php
declare(strict_types=1);
namespace ShamCash\Enums;
enum TransactionType: int { case Payment = 1; case Refund = 2; }
