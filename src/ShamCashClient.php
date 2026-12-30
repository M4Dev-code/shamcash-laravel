<?php
declare(strict_types=1);
namespace ShamCash;
use ShamCash\Contracts\{Gateway,Transport};
use ShamCash\Data\{CreateBill,RefundBill,TransactionQuery,Payload};
use ShamCash\Exceptions\ProtocolException;
final class ShamCashClient implements Gateway {
 public function __construct(private readonly Transport $transport) {}
 public function createBill(CreateBill $request): array { return $this->transport->post('createBill',$request->fields()); }
 public function getBillInfo(string $billNo): array { return $this->transport->post('getBillInfo',['billNo'=>Payload::billNo($billNo)]); }
 public function refundBill(RefundBill $request): array { return $this->transport->post('refundBill',$request->fields()); }
 public function getTransactions(?TransactionQuery $query=null): array { return $this->transport->post('getTransactions',($query??new TransactionQuery())->fields()); }
 public function transactions(?TransactionQuery $query=null): \Generator {
  $query??=new TransactionQuery();
  do {
   $page=$this->getTransactions($query);
   if(!is_bool($page['hasMore']??null) || !is_array($page['list']??null) || !array_is_list($page['list'])) throw new ProtocolException('Invalid transaction page.');
   $last=$query->afterTranId;
   foreach($page['list'] as $row) { if(!is_array($row) || !is_int($row['tranId']??null) || $row['tranId']<=$last) throw new ProtocolException('Invalid transaction sequence.'); $last=$row['tranId']; yield $row; }
   if(!$page['hasMore']) return;
   if($last===$query->afterTranId || ($page['lastReturnedTranId']??null)!==$last) throw new ProtocolException('Cursor did not advance.');
   $query=$query->after($last);
  } while(true);
 }
}
