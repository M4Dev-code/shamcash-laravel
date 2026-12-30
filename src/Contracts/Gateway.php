<?php
declare(strict_types=1);
namespace ShamCash\Contracts;
use ShamCash\Data\{CreateBill,RefundBill,TransactionQuery};
interface Gateway {
 public function createBill(CreateBill $request): array;
 public function getBillInfo(string $billNo): array;
 public function refundBill(RefundBill $request): array;
 public function getTransactions(?TransactionQuery $query=null): array;
 public function transactions(?TransactionQuery $query=null): \Generator;
}
