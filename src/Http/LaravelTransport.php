<?php
declare(strict_types=1);
namespace ShamCash\Http;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\ConnectionException;
use ShamCash\Contracts\Transport;
use ShamCash\Data\Payload;
use ShamCash\Security\Jwe;
use ShamCash\Exceptions\{ApiException,TransportException,ProtocolException};
final class LaravelTransport implements Transport {
 public function __construct(private Factory $http,private Jwe $jwe,private string $baseUrl,#[\SensitiveParameter] private string $agentKey,private int $timeout=15,private int $connectTimeout=5) {
  if (!filter_var($baseUrl,FILTER_VALIDATE_URL) || parse_url($baseUrl,PHP_URL_SCHEME)!=='https' || parse_url($baseUrl,PHP_URL_USER)!==null || parse_url($baseUrl,PHP_URL_QUERY)!==null || parse_url($baseUrl,PHP_URL_FRAGMENT)!==null || trim($agentKey)==='' || $timeout<1 || $connectTimeout<1) throw new \InvalidArgumentException('Configure HTTPS base URL and agent key.');
 }
 public function post(string $endpoint,array $fields): array {
  if(!in_array($endpoint,['createBill','getBillInfo','refundBill','getTransactions'],true)) throw new \InvalidArgumentException('Unknown endpoint.');
  try { $response=$this->http->asJson()->acceptJson()->connectTimeout($this->connectTimeout)->timeout($this->timeout)->withOptions(['allow_redirects'=>false])->post(rtrim($this->baseUrl,'/').'/api/ElectronicPayment/'.$endpoint,['agentKey'=>$this->agentKey,'encData'=>$this->jwe->encryptJson(Payload::json($fields))]); }
  catch(ConnectionException) { throw new TransportException(); }
  if($response->status()!==200) throw new TransportException($response->status());
  try { $body=json_decode($response->body(),true,512,JSON_THROW_ON_ERROR|JSON_BIGINT_AS_STRING); } catch(\JsonException) { throw new ProtocolException('Invalid response JSON.'); }
  if(!is_array($body) || !is_int($body['result']??null) || !is_bool($body['succeeded']??null) || !is_string($body['message']??null) || !array_key_exists('data',$body)) throw new ProtocolException('Invalid response envelope.');
  if($body['result']!==2500 || !$body['succeeded']) throw new ApiException($body['result'],$body['message']);
  if(!is_array($body['data'])) throw new ProtocolException('Missing success data.');
  return $body['data'];
 }
}
