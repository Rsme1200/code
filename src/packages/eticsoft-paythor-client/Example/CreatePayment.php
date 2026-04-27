<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;


use Eticsoft\PaythorClient\Models\Payment\Create;
use Eticsoft\PaythorClient\Models\Payment\Payer;
use Eticsoft\PaythorClient\Models\Payment\Order;
use Eticsoft\PaythorClient\Models\Payment\Address;
use Eticsoft\PaythorClient\Models\Payment\Cart;
use Eticsoft\PaythorClient\Models\Payment\Shipping;
use Eticsoft\PaythorClient\Models\Payment\Invoice;

$paythor = new PaythorClient();

// $paythor->setToken('token_a2NNZEVHYnAzV001L0pVZ0NFV1UrZ09FQ2d0dmJUK2lsbVpuYVlLRXBWVzlTeitqWHdOS0w5dE9LcEJWVmhTL3d0TDFWaWQ1TVk0TE9qRVFWRHdKRkE9PQ');

$paythor->setPublicKey('public_VDBlbWlLV2lIMWtkRG1GNXlMRFAyS0IvSVM0YnRRMzlpbjNxRVNFRFE0MDQ0eW5YWVYva2dhQjlqeGxwSDI2dHJ2YWdndDdJMjVEOHNraVlHcWJsMUE9PQ');
$paythor->setPrivateKey('secret_f29fb4c04fc5f76fb8d4563c496b15d8d8aed0d444a9cba5f1779b99f0bf3f2954febac2a7b7136678a960e9652229dbbfc35eb66ddbbadc3065a5f8be445dac');

$paythor->setProgramId(1);
$paythor->setAppId(1);

$cart = new Cart();
$cart->addItem('123456', 'Ürün 1', 'product', '100', 1);
$cart->addItem('123456', 'Ürün 2', 'product', '100', 2);
$cart->addItem('123456', 'Ürün 3', 'product', '100', 1);

$create = new Create();
$create->setAmount($cart->getTotalPrice());
$create->setCurrency('TRY');
$create->setMethod('creditcard'); 

$address = new Address();
$address->setCountry('TR');
$address->setCity('İstanbul');
$address->setLine1('Bağdat Caddesi No:123');
$address->setPostalCode('34710');
$address->setState('Kadıköy');


$payer = new Payer();
$payer->setEmail('ahmet@ornek.com');
$payer->setFirstName('Ahmet');
$payer->setLastName('Yılmaz');
$payer->setAddress($address);
$payer->setIp('127.0.0.1');
$payer->setPhone('05555555555');

$shipping = new Shipping();
$shipping->setFirstName('Ahmet');
$shipping->setLastName('Yılmaz');
$shipping->setPhone('05301234567');
$shipping->setEmail('ahmet@ornek.com');
$shipping->setAddress($address);


$invoice = new Invoice();
$invoice->setId('123456');
$invoice->setFirstName('Ahmet');
$invoice->setLastName('Yılmaz');
$invoice->setPrice($cart->getTotalPrice());
$invoice->setQuantity(1);

$order = new Order();
$order->setCart($cart);
$order->setShipping($shipping);
$order->setInvoice($invoice);
 
$payment = $paythor->payment()->create($create, $payer, $order);
print_r($payment);  
