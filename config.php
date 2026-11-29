<?php
return [
    'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
    'port' => (int)(getenv('REDIS_PORT') ?: 6379),
    'prefix' => getenv('REDIS_PREFIX') ?: 'wa:redis-demo:',
];
