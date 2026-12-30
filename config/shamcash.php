<?php
return [
 'base_url'=>env('SHAMCASH_BASE_URL'), 'agent_key'=>env('SHAMCASH_AGENT_KEY'), 'secret_key'=>env('SHAMCASH_SECRET_KEY'),
 'token_ttl'=>300, 'clock_skew'=>30, 'timeout'=>15, 'connect_timeout'=>5,
 'webhook_enabled'=>env('SHAMCASH_WEBHOOK_ENABLED',false), 'webhook_path'=>'api/webhooks/shamcash',
];
