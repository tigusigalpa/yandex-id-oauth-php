# Yandex ID OAuth PHP

![Yandex ID/OAuth PHP SDK](https://github.com/user-attachments/assets/87227db6-8d98-4c00-961d-bfe82e174021)

<p align="center">
  <a href="https://github.com/tigusigalpa/yandex-id-oauth-php">
    <img src="https://img.shields.io/badge/PHP-7.4%2B-blue.svg" alt="PHP Version">
  </a>
  <a href="https://github.com/tigusigalpa/yandex-id-oauth-php">
    <img src="https://img.shields.io/badge/Laravel-8%2C%209%2C%2010%2C%2011%2C%2012-red.svg" alt="Laravel Version">
  </a>
  <a href="https://github.com/tigusigalpa/yandex-id-oauth-php/blob/master/LICENSE">
    <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
  </a>
</p>

<p align="center">
  <strong>🔐 Full-featured OAuth client for Yandex ID with seamless Laravel integration</strong>
</p>

<p align="center">
  <em>Yandex ID authorization: URL building, code-to-token exchange, token refresh, and user profile retrieval</em>
</p>

> 📖 **Русская версия:** [тут](README.md)

---

## 📋 Table of Contents

- [🚀 Features](#-features)
- [🔧 Creating a Yandex OAuth Application](#-creating-a-yandex-oauth-application)
- [💾 Installation](#-installation)
- [⚙️ Laravel Integration](#️-laravel-integration)
- [🎯 Configuration](#-configuration)
- [📖 Usage](#-usage)
- [🛡️ Error Handling](#️-error-handling)
- [📚 Documentation](#-documentation)

---

## 🚀 Features

- ✅ **`authUrl()`** — Build authorization URL (`response_type=code`)
- ✅ **`exchangeCode()`** — Exchange authorization code for OAuth token (returns `TokenResponse`)
- ✅ **`refreshToken()`** — Refresh token using `refresh_token` (returns `TokenResponse`)
- ✅ **`getUserInfo()`** — Get user profile by `access_token` (returns `UserInfo`)
- ✅ **`revokeToken()`** — Revoke access token
- 🎯 **Full Laravel integration**: service provider, facade, publishable config
- 🔒 **PKCE support** for enhanced security
- ⚡ **Custom exceptions** for detailed error handling
- 📝 **PSR-3 logging** with automatic Laravel integration
- 🏗️ **DTO classes** for structured responses

---

## 🔧 Creating a Yandex OAuth Application

### Step 1: Application Registration

1. Go to [Yandex OAuth Console](https://oauth.yandex.ru/)
2. Click the **"+ Create"** button
3. In the popup window, specify the application type:
    - ✅ **For user authorization** (recommended for web services)
    - For API access or debugging

### Step 2: Basic Information

**Step 1/4:**

- 📝 **Service name** — Enter your application name
- 🖼️ **Service icon** — Attach an icon (recommended 128x128px)
- 📧 **Contact email** — Specify contact email

**Step 2/4:**

- 🌐 **Application platforms** — Must select **"Web services"**
- 🔗 **Redirect URI** — Enter the redirect URL after authorization:
  ```
  https://your.app/callback/yandex
  ```
- 🏠 **Suggest Hostname** — Host of the page where the authorization button will be placed

### Step 3: Access Permissions

**Step 3/4:**
Select necessary user data access permissions:

- 📅 **Access to date of birth**
- 📧 **Access to email address**
- 👤 **Access to login, first name, last name, and gender**
- 📸 **Access to user portrait**
- 📱 **Access to phone number**

> 💡 **Tip:** Select only the permissions that are actually necessary for your application.

### Step 4: Completion

**Step 4/4:**

- ✅ Check all entered data
- ✅ Click "Create application"

After creation, you will receive:

- 🔑 **Client ID** — client identifier
- 🔐 **Client Secret** — secret key

> 📖 **Documentation:** We use the confirmation method via `code` from a special
> URL. [More details in Yandex documentation](https://yandex.ru/dev/id/doc/ru/codes/code-url)

---

## 💾 Installation

1. Add a `path` type repository to your project's root `composer.json`:
   ```json
   {
     "repositories": [
       { "type": "path", "url": "public_html/packages/yandex-id-oauth-php" }
     ]
   }
   ```

2. Install the package:
   ```bash
   composer require tigusigalpa/yandex-id-oauth-php --prefer-source
   ```

---

## ⚙️ Laravel Integration

- 🔄 **Auto-discovery of provider and facade** is enabled
- 📋 **Publish config:**
  ```bash
  php artisan vendor:publish --tag=yandexid-config
  ```

---

## 🎯 Configuration

`config/yandexid.php` is managed via `.env`:

| Variable                       | Description         | Example                            |
|--------------------------------|---------------------|------------------------------------|
| `YANDEX_ID_CLIENT_ID`          | Your application ID | `your_client_id`                   |
| `YANDEX_ID_CLIENT_SECRET`      | Secret key          | `your_client_secret`               |
| `YANDEX_ID_REDIRECT_URI`       | Redirect URL        | `https://your.app/callback/yandex` |
| `YANDEX_ID_SCOPE`              | Access permissions  | `login:email login:info`           |
| `YANDEX_ID_FORCE_CONFIRM`      | Force confirmation  | `false`                            |
| `YANDEX_ID_AUTH_BASE`          | OAuth base URL      | `https://oauth.yandex.ru`          |
| `YANDEX_ID_USER_INFO_ENDPOINT` | User info URL       | `https://login.yandex.ru/info`     |
| `YANDEX_ID_USER_INFO_AUTH`     | Authorization type  | `OAuth`                            |

**Example `.env`:**

```env
YANDEX_ID_CLIENT_ID=your_client_id
YANDEX_ID_CLIENT_SECRET=your_client_secret
YANDEX_ID_REDIRECT_URI=https://your.app/callback/yandex
YANDEX_ID_SCOPE=login:email login:info
YANDEX_ID_FORCE_CONFIRM=false
YANDEX_ID_USER_INFO_AUTH=OAuth
```

---

## 📖 Usage

### Via Facade

```php
use Tigusigalpa\YandexID\Facades\YandexId;
use Tigusigalpa\YandexID\Dto\TokenResponse;
use Tigusigalpa\YandexID\Dto\UserInfo;

// 🎯 Get authorization URL
$url = YandexId::authUrl(state: 'abc123');

// 🔄 Exchange code for token (returns TokenResponse)
$token = YandexId::exchangeCode($code);
echo $token->accessToken; // string
echo $token->expiresIn;   // int|null

// 👤 Get user information (returns UserInfo)
$profile = YandexId::getUserInfo($token->accessToken);
echo $profile->getDisplayName(); // string
echo $profile->getPrimaryEmail(); // string|null

// 🔄 Refresh token
$refreshed = YandexId::refreshToken($token->refreshToken);

// 🗑️ Revoke token
$success = YandexId::revokeToken($token->accessToken);
```

### PKCE and State Validation

```php
use Tigusigalpa\YandexID\Facades\YandexId;

// 🔐 Generate authorization URL with PKCE
$auth = YandexId::authUrlWithPkce(state: null, prompt: null);
// Save $auth['state'] and $auth['verifier'] in session
$url = $auth['url'];

// ✅ After redirect, validate state
$isValid = YandexId::validateState($_GET['state'] ?? '', session('yandex_state'));
if (!$isValid) {
    // handle CSRF error
}

// 🔄 Exchange code for token via PKCE
$tokens = YandexId::exchangeCodeWithPkce($_GET['code'], session('yandex_verifier'));
```

### Via DI

```php
use Tigusigalpa\YandexID\YandexIdClient;

public function __construct(YandexIdClient $yandex)
{
    $this->yandex = $yandex;
}

$url = $this->yandex->authUrl('xyz');
$token = $this->yandex->exchangeCode($code); // TokenResponse
$profile = $this->yandex->getUserInfo($token->accessToken); // UserInfo
```

### Usage without Laravel (Standalone PHP)

The library can be used without Laravel as a regular PHP package:

```php
<?php
require_once 'vendor/autoload.php';

use Tigusigalpa\YandexID\YandexIdClient;
use Tigusigalpa\YandexID\Dto\TokenResponse;
use Tigusigalpa\YandexID\Dto\UserInfo;
use Psr\Log\NullLogger;

// 🚀 Create client
$client = new YandexIdClient(
    clientId: 'your_client_id',
    clientSecret: 'your_client_secret',
    redirectUri: 'https://your.app/callback/yandex',
    scope: 'login:email login:info',
    forceConfirm: false,
    authBase: 'https://oauth.yandex.ru',
    userInfoEndpoint: 'https://login.yandex.ru/info',
    userInfoAuth: 'OAuth',
    httpClient: null, // Use Guzzle by default
    logger: new NullLogger() // or your PSR-3 logger
);

// 🎯 Get authorization URL
$authUrl = $client->authUrl('random_state_123');
header('Location: ' . $authUrl);
exit;

// 🔄 Exchange code for token (in callback)
$code = $_GET['code'] ?? '';
$token = $client->exchangeCode($code);

echo "Access Token: " . $token->accessToken . "\n";
echo "Expires In: " . $token->expiresIn . "\n";
echo "Refresh Token: " . $token->refreshToken . "\n";

// 👤 Get user information
$profile = $client->getUserInfo($token->accessToken);
echo "User ID: " . $profile->id . "\n";
echo "Login: " . $profile->login . "\n";
echo "Name: " . $profile->getFullName() . "\n";
echo "Email: " . $profile->getPrimaryEmail() . "\n";

// 🔄 Refresh token
$newToken = $client->refreshToken($token->refreshToken);

// 🗑️ Revoke token
$success = $client->revokeToken($token->accessToken);
echo "Token revoked: " . ($success ? 'Yes' : 'No') . "\n";
```

#### PKCE Example (without Laravel)

```php
<?php
require_once 'vendor/autoload.php';

use Tigusigalpa\YandexID\YandexIdClient;
use Psr\Log\NullLogger;

session_start();

$client = new YandexIdClient(
    'your_client_id',
    'your_client_secret',
    'https://your.app/callback/yandex',
    'login:email login:info',
    false,
    'https://oauth.yandex.ru',
    'https://login.yandex.ru/info',
    'OAuth',
    null,
    new NullLogger()
);

// 🔐 Generate PKCE parameters and save to session
$auth = $client->authUrlWithPkce();
$_SESSION['yandex_state'] = $auth['state'];
$_SESSION['yandex_verifier'] = $auth['verifier'];

// Redirect to authorization
header('Location: ' . $auth['url']);
exit;

// In callback processing:
$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';

// ✅ Validate state
if (!$client->validateState($state, $_SESSION['yandex_state'])) {
    die('Invalid state - CSRF protection');
}

// 🔄 Exchange code for token via PKCE
$token = $client->exchangeCodeWithPkce($code, $_SESSION['yandex_verifier']);

// Clean session
unset($_SESSION['yandex_state'], $_SESSION['yandex_verifier']);
```

---

## 🛡️ Error Handling

The library uses structured exceptions:

```php
use Tigusigalpa\YandexID\Facades\YandexId;
use Tigusigalpa\YandexID\Exceptions\ApiException;
use Tigusigalpa\YandexID\Exceptions\InvalidRequestException;

try {
    $token = YandexId::exchangeCode($code);
} catch (InvalidRequestException $e) {
    // ❌ Input validation error
    echo $e->getMessage();
} catch (ApiException $e) {
    // ❌ Yandex API error
    echo $e->getMessage();
    echo $e->getContext()['status']; // HTTP status
}
```

---

## 📚 Documentation

- 🌐 [About Yandex ID Service](https://yandex.ru/dev/id/doc/ru/)
- 🔗 [API Connection](https://yandex.ru/dev/id/doc/ru/how-to)
- 📝 [Application Registration](https://yandex.ru/dev/id/doc/ru/register-client)
- 🔍 [Getting Code from URL](https://yandex.ru/dev/id/doc/ru/codes/code-url)
- 🔄 [Code-to-Token Exchange](https://yandex.ru/dev/id/doc/ru/codes/code-url#token)

---

## 👨‍💻 Author and License

- 👤 **Author:** Igor Sazonov (`tigusigalpa`)
- 📧 **Email:** `sovletig@gmail.com`
- 🐙 **GitHub:** [https://github.com/tigusigalpa/yandex-id-oauth-php](https://github.com/tigusigalpa/yandex-id-oauth-php)
- 📄 **License:** MIT

---

<p align="center">
  <strong>⭐ If the library helped you, give it a star on GitHub!</strong>
</p>
