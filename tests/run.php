<?php
declare(strict_types=1);
spl_autoload_register(function(string $class): void {
    if(str_starts_with($class,'ShamCash\\')) require __DIR__.'/../src/'.str_replace('\\','/',substr($class,9)).'.php';
});
use ShamCash\Security\Jwe;
use ShamCash\Data\{Amount,Payload,CreateBill,RefundBill,TransactionQuery};
use ShamCash\Enums\Currency;
use ShamCash\Contracts\Transport;
use ShamCash\ShamCashClient;
use ShamCash\Webhooks\WebhookVerifier;
use ShamCash\Exceptions\{InvalidToken,ProtocolException};
$n=0;
function check(bool $ok): void { global $n; if(!$ok) throw new RuntimeException('Check failed #'.($n+1)); $n++; }
function rejects(callable $fn,string $class): void { try { $fn(); } catch(Throwable $e) { check($e instanceof $class); return; } throw new RuntimeException('Expected '.$class); }
$key=base64_encode(random_bytes(32)); $jwe=new Jwe($key); $now=time();
$token=$jwe->encrypt(['billNo'=>'A','tranId'=>7,'statusId'=>4],$now);
check(count(explode('.',$token))===5); check(explode('.',$token)[1]==='');
check($jwe->decrypt($token,$now)['exp']===$now+300);
check($jwe->encrypt(['billNo'=>'A'],$now)!==$jwe->encrypt(['billNo'=>'A'],$now));
$parts=explode('.',$token); $parts[4][0]=$parts[4][0]==='A'?'B':'A';
rejects(fn()=>$jwe->decrypt(implode('.',$parts)),InvalidToken::class);
rejects(fn()=>$jwe->decrypt($token,$now+301),InvalidToken::class);
rejects(fn()=>$jwe->decrypt($token,$now-31),InvalidToken::class);
rejects(fn()=>(new Jwe(base64_encode(random_bytes(32))))->decrypt($token),InvalidToken::class);
rejects(fn()=>new Jwe('wrong'),InvalidArgumentException::class);
check((new WebhookVerifier($jwe))->verify($token)->tranId===7);
check((new WebhookVerifier($jwe))->verify($jwe->encrypt(['billNo'=>'A','tranId'=>null,'statusId'=>3]))->tranId===null);
rejects(fn()=>(new WebhookVerifier($jwe))->verify($jwe->encrypt(['billNo'=>'A','tranId'=>null,'statusId'=>4])),InvalidToken::class);
check(Payload::json(['amount'=>new Amount('9999999999999999.99')])==='{"amount":9999999999999999.99}');
foreach(['0','-1','1.001','10000000000000000','1e3'] as $a) rejects(fn()=>new Amount($a),InvalidArgumentException::class);
rejects(fn()=>new TransactionQuery('2026-02-30'),InvalidArgumentException::class);
rejects(fn()=>new TransactionQuery(limit:9),InvalidArgumentException::class);
rejects(fn()=>new RefundBill('A',new Amount('1'),'short'),InvalidArgumentException::class);
$transport=new class implements Transport {
 public array $calls=[];
 public function post(string $endpoint,array $fields):array { $this->calls[]=[$endpoint,$fields]; if($endpoint!=='getTransactions') return []; return $fields['afterTranId']===0?['list'=>[['tranId'=>1]],'hasMore'=>true,'lastReturnedTranId'=>1]:['list'=>[['tranId'=>2]],'hasMore'=>false,'lastReturnedTranId'=>2]; }
};
$c=new ShamCashClient($transport);
$c->createBill(new CreateBill('A',new Amount('1'),Currency::USD,'https://example.com/cb','https://example.com/return'));
$c->getBillInfo('A'); $c->refundBill(new RefundBill('A',new Amount('1'),'0123456789'));
check(array_column($transport->calls,0)===['createBill','getBillInfo','refundBill']);
check($transport->calls[0][1]['currencyId']===1);
check(array_column(iterator_to_array($c->transactions(),false),'tranId')===[1,2]);
check($transport->calls[4][1]['afterTranId']===1);
$bad=new ShamCashClient(new class implements Transport { public function post(string $endpoint,array $fields):array {return ['list'=>[],'hasMore'=>true,'lastReturnedTranId'=>0];} });
rejects(fn()=>iterator_to_array($bad->transactions()),ProtocolException::class);
echo "$n checks passed.\n";
