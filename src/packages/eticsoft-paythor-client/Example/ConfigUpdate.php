<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
use Eticsoft\PaythorClient\Models\Config\PaymentOptionsUpdate; 

$paythor = new PaythorClient();
 
$paythor->setToken('token_a2NNZEVHYnAzV001L0pVZ0NFV1UrZ09FQ2d0dmJUK2lsbVpuYVlLRXBWVzlTeitqWHdOS0w5dE9LcEJWVmhTL3d0TDFWaWQ1TVk0TE9qRVFWRHdKRkE9PQ');

$paymentOptionsUpdate = new PaymentOptionsUpdate(); 
$paymentOptionsUpdate->addInstallment('default', 1, 0.0, 0.0, 'Garanti');
$paymentOptionsUpdate->addInstallment('bonus', 3, 1.5, 0.5, 'Garanti'); 
$paymentOptionsUpdate->addInstallment('bonus', 6, 1.5, 0.5, 'Garanti'); 
$paymentOptionsUpdate->addInstallment('bonus', 9, 1.5, 0.5, 'Garanti'); 
$paymentOptionsUpdate->addInstallment('bonus', 12, 1.5, 0.5, 'Garanti'); 

$response = $paythor->config()->updatePaymentOptions($paymentOptionsUpdate);

print_r($response);
exit;
