<?php
declare(strict_types=1);
namespace ShamCash\Enums;
enum BillStatus: int { case Pending = 1; case Refunded = 2; case Expired = 3; case Paid = 4; case PartlyRefunded = 5; }
