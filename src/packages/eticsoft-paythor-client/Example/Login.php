<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
use Eticsoft\PaythorClient\Workflows\Login; 

$paythor = new PaythorClient();

$paythor->setToken('your_token_here');

$paythor->setProgramId(1);
$paythor->setAppId(103);

$login = new Login($paythor);
$data = $login->login('info@eticsoft.com', '12345678Ba!');

print_r($data);
