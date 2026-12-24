---
layout: page
title: Installation
sidebar_label: Installation
nav_order: 2
---

## System requirements

Before We start, you should known related requirements for your environment:

- PHP 8.3 or above.
- PHP Sessions (or use stateless mode for OAuth2, OpenID and OpenID Connect)
- HTTP client with PSR-18 compatibility and PSR-17 factories, see [how to choose it](#choosing-http-client)
- JSON extension

## Installation

The recommended way to install `socialconnect/auth` is via Composer.

1. If you do not have composer installed, download the [`composer.phar`](https://getcomposer.org/composer.phar) executable or use the installer.

```sh
$ curl -sS https://getcomposer.org/installer | php
```

2. Run `php composer.phar require socialconnect/auth` or add a new requirement in your composer.json.

```json
{
  "require": {
    "socialconnect/auth": "^4.0"
  }
}
```

## Getting started

## Choosing HTTP Client
 
After installation `socialconnect/auth`, you should decided what HTTP-client you will use, the main requirement that HTTP-client
should be compatibility with PSR-18.

### Using guzzle (recommended)

Run `composer require guzzlehttp/guzzle`

```php
$httpClient = new \GuzzleHttp\Client();
$httpFactory = new \GuzzleHttp\Psr7\HttpFactory();

$httpStack = new \SocialConnect\Common\HttpStack(
    // HTTP-client `Psr\Http\Client\ClientInterface`
    $httpClient,
    // RequestFactory that implements Psr\Http\Message\RequestFactoryInterface
    $httpFactory,
    // StreamFactory that implements Psr\Http\Message\StreamFactoryInterface
    $httpFactory
);
```

You can use any other HTTP client with PSR-18 compatibility in the same way.

`socialconnect/http-client` is not recommended anymore: it requires `guzzlehttp/psr7` 1.x, which Composer refuses to
install because of security advisories.

#### Caching (useful for OpenID & OpenIDConnect)

Providers like OpenID & OpenIDConnect require us to request a specification (and JWK(s) for OpenIDConnect).

It's not a good practice to request it every time, because it's an unneeded round trip to the server,
if you are using OpenID or OpenIDConnect we suggest you to use cache.

Run `composer require kevinrob/guzzle-cache-middleware symfony/cache`

```php
$cache = new \Symfony\Component\Cache\Psr16Cache(
    new \Symfony\Component\Cache\Adapter\PhpFilesAdapter(
        'socialconnect',
        0,
        __DIR__ . '/cache'
    )
);

$handlerStack = \GuzzleHttp\HandlerStack::create();
$handlerStack->push(
    new \Kevinrob\GuzzleCache\CacheMiddleware(
        new \Kevinrob\GuzzleCache\Strategy\PrivateCacheStrategy(
            // You can use any library with PSR-16 (simple-cache) compatibility
            new \Kevinrob\GuzzleCache\Storage\Psr16CacheStorage($cache)
        )
    ),
    'cache'
);

$httpClient = new \GuzzleHttp\Client(['handler' => $handlerStack]);
```

## Configure AuthService

```php
$configureProviders = [
    'redirectUri' => 'http://sconnect.local/auth/cb/${provider}/',
    'provider' => [
        'facebook' => [
            'applicationId' => '',
            'applicationSecret' => '',
            'scope' => ['email'],
            'options' => [
                'identity.fields' => [
                    'email',
                    'picture.width(99999)'
                ],
            ],
        ],
    ],
];

/**
 * By default collection factory is null, in this case Auth\Service will create 
 * a new instance of \SocialConnect\Auth\CollectionFactory
 * you can use custom or register another providers by CollectionFactory instance
 */
$collectionFactory = null;

$service = new \SocialConnect\Auth\Service(
    $httpStack,
    new \SocialConnect\Provider\Session\Session(),
    $configureProviders,
    $collectionFactory
);
```

If the service you need is not in the list of [supported providers](/providers.html), see how to
[create a custom provider](/custom-provider.html).

## Write code in your Controller

Next create you loginAction:

```php
$providerName = 'facebook';

$provider = $service->getProvider($providerName);
header('Location: ' . $provider->makeAuthUrl());
```

And implement callback handler:

```php
$providerName = 'facebook';

$provider = $service->getProvider($providerName);
$accessToken = $provider->getAccessTokenByRequestParameters($_GET);
var_dump($accessToken);

$user = $provider->getIdentity($accessToken);
var_dump($user);
```
