# Paythor PHP İstemci Örnekleri

Bu depo, Eticsoft Paythor PHP istemcisinin temel kullanımını gösteren örnekler içerir.

## Kurulum

Projeyi klonladıktan sonra, bağımlılıkları yüklemek için aşağıdaki komutu çalıştırın:

```bash
composer install
```

## Kullanım Adımları

Aşağıdaki adımları izleyerek Paythor API'si ile etkileşim kurabilirsiniz. Her adım için ilgili PHP betiğini `Example` klasöründe bulabilirsiniz.

### 1. Giriş Yapma (Login)

İlk adım olarak, Paythor sistemine giriş yapmanız gerekmektedir. Bu işlem için `Example/Login.php` dosyasını kullanabilirsiniz. Bu betik, API anahtarınızı (token) kullanarak oturum açar.

**Örnek:** `Example/Login.php`
```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
use Eticsoft\PaythorClient\Workflows\Login; 

$paythor = new PaythorClient();

// TODO: 'your_token_here' kısmını kendi API anahtarınızla değiştirin.
$paythor->setToken('your_token_here');

$paythor->setProgramId(1); // Program ID'nizi girin
$paythor->setAppId(103);   // Uygulama ID'nizi girin

$login = new Login($paythor);
$data = $login->login('info@eticsoft.com', '12345678Ba!'); // Giriş bilgilerinizi girin

print_r($data);

?>
```

### 2. Gateway Kurulumu veya Güncellemesi

Giriş yaptıktan sonra, bir ödeme ağ geçidi (gateway) kurmanız veya mevcut bir ağ geçidini güncellemeniz gerekebilir.

*   **Yeni bir gateway kurmak için:** `Example/GatewayInstall.php`
*   **Mevcut bir gateway'i güncellemek için:** `Example/GatewayUpdate.php`

Bu betikler, ağ geçidi ayarlarınızı (örneğin, test modu, kullanıcı adı, şifre vb.) yapılandırmanıza olanak tanır.

**Örnek (Gateway Kurulumu):** `Example/GatewayInstall.php`
```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
use Eticsoft\PaythorClient\Models\Gateway\Config;

$paythor = new PaythorClient();

// TODO: 'token_...' kısmını Login.php adımından aldığınız geçerli bir token ile değiştirin.
$paythor->setToken('token_a2NNZEVHYnAzV001L0pVZ0NFV1UrZ09FQ2d0dmJUK2lsbVpuYVlLRXBWVzlTeitqWHdOS0w5dE9LcEJWVmhTL3d0TDFWaWQ1TVk0TE9qRVFWRHdKRkE9PQ');

$config = new Config();
$config->setParams('tdmode', '3D');
$config->setParams('test_mode', 'on');
$config->setParams('usr', '1234567890'); // Gateway kullanıcı adınız
$config->setParams('pas', '1234567890'); // Gateway şifreniz
$config->setParams('mid', '1234567890'); // Merchant ID
$config->setParams('tid', '1234567890'); // Terminal ID
$config->setParams('sec', '1234567890'); // Güvenlik anahtarı (varsa)
 
$response = $paythor->gateway()->install('Garanti', $config); // 'Garanti' yerine kullanmak istediğiniz gateway adını yazın
print_r($response);

?>
```

### 3. Ödeme Seçeneklerini Güncelleme

Gateway yapılandırmasından sonra, ödeme seçeneklerinizi (örneğin, taksit seçenekleri) güncellemeniz gerekebilir. `Example/ConfigUpdate.php` betiği bu işlem için kullanılır.

**Örnek:** `Example/ConfigUpdate.php`
```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
use Eticsoft\PaythorClient\Models\Config\PaymentOptionsUpdate; 

$paythor = new PaythorClient();
 
// TODO: 'token_...' kısmını Login.php adımından aldığınız geçerli bir token ile değiştirin.
$paythor->setToken('token_a2NNZEVHYnAzV001L0pVZ0NFV1UrZ09FQ2d0dmJUK2lsbVpuYVlLRXBWVzlTeitqWHdOS0w5dE9LcEJWVmhTL3d0TDFWaWQ1TVk0TE9qRVFWRHdKRkE9PQ');

$paymentOptionsUpdate = new PaymentOptionsUpdate(); 
$paymentOptionsUpdate->addInstallment('default', 1, 0.0, 0.0, 'Garanti'); // Gateway adını kontrol edin
$paymentOptionsUpdate->addInstallment('bonus', 3, 1.5, 0.5, 'Garanti'); 
// İhtiyaçlarınıza göre daha fazla taksit seçeneği ekleyebilirsiniz.

$response = $paythor->config()->updatePaymentOptions($paymentOptionsUpdate);

print_r($response);
exit;

?>
```

### 4. Ödeme Oluşturma

Tüm yapılandırmalar tamamlandıktan sonra, bir ödeme oluşturabilirsiniz. `Example/CreatePayment.php` betiği, bir alışveriş sepeti, ödeme yapacak kişi bilgileri ve sipariş detayları ile nasıl ödeme oluşturulacağını gösterir.

Bu adımda, API anahtarı (token) yerine **Public Key** ve **Private Key** kullanıldığına dikkat edin.

**Örnek:** `Example/CreatePayment.php`
```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eticsoft\PaythorClient\PaythorClient;
// ... diğer using ifadeleri ...

$paythor = new PaythorClient();

// TODO: PublicKey ve PrivateKey değerlerinizi girin.
$paythor->setPublicKey('public_VDBlbWlLV2lIMWtkRG1GNXlMRFAyS0IvSVM0YnRRMzlpbjNxRVNFRFE0MDQ0eW5YWVYva2dhQjlqeGxwSDI2dHJ2YWdndDdJMjVEOHNraVlHcWJsMUE9PQ');
$paythor->setPrivateKey('secret_f29fb4c04fc5f76fb8d4563c496b15d8d8aed0d444a9cba5f1779b99f0bf3f2954febac2a7b7136678a960e9652229dbbfc35eb66ddbbadc3065a5f8be445dac');

$paythor->setProgramId(1); // Program ID'nizi girin
$paythor->setAppId(1);     // Uygulama ID'nizi girin

// ... (sepet, ödeme yapan, sipariş detayları) ...
 
$payment = $paythor->payment()->create($create, $payer, $order);
print_r($payment);  

?>
```

## Destek

Daha fazla bilgi veya destek için [Eticsoft](https://www.eticsoft.com) ile iletişime geçebilirsiniz. 