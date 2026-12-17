<?php
require_once __DIR__ . '/../includes/functions.php';

if (!CAPTCHA_ENABLED) {
    json_response(['ok' => true, 'enabled' => false]);
}

$challenge = captcha_generate();
json_response(['ok' => true, 'enabled' => true, 'id' => $challenge['id'], 'question' => $challenge['question']]);
