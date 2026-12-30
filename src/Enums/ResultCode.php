<?php
declare(strict_types=1);
namespace ShamCash\Enums;
enum ResultCode: int {
 case GeneralError = 1000; case InsufficientBalance = 1304; case ReceiverBlocked = 1322;
 case CustomError = 1700; case InvalidAgentKey = 1701; case InactiveAgent = 1702;
 case BillNotFound = 1703; case DuplicateBill = 1704; case InvalidEncryptedData = 1705;
 case AccountBlocked = 1706; case BillNotPaid = 1707; case RefundExceedsBalance = 1708; case Success = 2500;
}
