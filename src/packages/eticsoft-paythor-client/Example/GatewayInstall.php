<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;

use Eticsoft\PaythorClient\Models\Gateway\Config;

$paythor = new PaythorClient();

$paythor->setToken('token_a2NNZEVHYnAzV001L0pVZ0NFV1UrZ09FQ2d0dmJUK2lsbVpuYVlLRXBWVzlTeitqWHdOS0w5dE9LcEJWVmhTL3d0TDFWaWQ1TVk0TE9qRVFWRHdKRkE9PQ');

$config = new Config();
$config->setParams('tdmode', '3D');
$config->setParams('test_mode', 'on');
$config->setParams('usr', '1234567890');
$config->setParams('pas', '1234567890');
$config->setParams('mid', '1234567890');
$config->setParams('tid', '1234567890');
$config->setParams('sec', '1234567890'); 
 
$response = $paythor->gateway()->install('Garanti', $config);
print_r($response);