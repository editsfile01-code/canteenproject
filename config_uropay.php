<?php

/*
|--------------------------------------------------------------------------
| UroPay Configuration
|--------------------------------------------------------------------------
*/

define("UROPAY_API_URL", "https://api.uropay.me");

define("UROPAY_API_KEY", "TEST_BBW9I6XR2CSBEI5C");

define("UROPAY_SECRET", "TEST_VYXZNPAL9QVJ7VS2ZUB25CUVLBJEXG7M6HH4T48SRE41IMUYKJ");

/*
|--------------------------------------------------------------------------
| Website
|--------------------------------------------------------------------------
*/

define(
    "SITE_URL",
    "http://localhost/Canteenshoping"
);

/*
|--------------------------------------------------------------------------
| Webhook
|--------------------------------------------------------------------------
|
| IMPORTANT:
| localhost cannot be called by UroPay servers.
|
| For automatic webhook confirmation you need a public HTTPS URL,
| for example:
|
| https://xxxx.ngrok-free.app/Canteenshoping/webhook.php
|
*/

define(
    "UROPAY_WEBHOOK_URL",
    SITE_URL . "/webhook.php"
);

?>