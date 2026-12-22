<?php

/*
|--------------------------------------------------------------------------
| EventSphere Payment Configuration
|--------------------------------------------------------------------------
| DEVELOPMENT / SANDBOX ONLY
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| eSEWA
|--------------------------------------------------------------------------
|
| UAT / TEST
|
*/

define(
    'ESEWA_MERCHANT_CODE',
    'EPAYTEST'
);

define(
    'ESEWA_SECRET_KEY',
    '8gBm/:&EnhH.1/q'
);

define(
    'ESEWA_PAYMENT_URL',
    'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
);

define(
    'ESEWA_STATUS_URL',
    'https://uat.esewa.com.np/api/epay/transaction/status/'
);


/*
|--------------------------------------------------------------------------
| SITE
|--------------------------------------------------------------------------
*/

if (!defined('PAYMENT_BASE_URL')) {
    define(
        'PAYMENT_BASE_URL',
        defined('APP_URL') ? APP_URL : 'http://localhost/eventsphere'
    );
}

?>