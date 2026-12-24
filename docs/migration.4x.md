---
layout: page
title: Migrating from SocialConnect/Auth 3.x to 4.x
parent: Documentation
sidebar_label: Migrating from 3.x to 4.x
nav_order: 2
---

3.x is no longer supported. It doesn't receive security fixes, including the fixes for Steam and OpenID Connect
described below, so we recommend that you upgrade as soon as possible.

# Requirements

PHP 8.3 or above is required.

```sh
$ composer require socialconnect/auth:^4.0
```

If you use `socialconnect/http-client`, replace it with Guzzle or any other client with PSR-18 compatibility,
[see installation](/installation.html#choosing-http-client).

# Removed providers

These services have shut down or closed their API, remove them from your configuration:

- `px500` (500px)
- `pixelpin` (PixelPin)
- `smashcast` (SmashCast)
- `steein` (Steein)

# Twitter uses OAuth2

`SocialConnect\OAuth1\Provider\Twitter` was replaced with `SocialConnect\OAuth2\Provider\Twitter`. The name of the
provider is still `twitter`.

1. Enable OAuth 2.0 for your application in the [developer portal](https://developer.x.com/en/apps)
2. Replace `applicationId` and `applicationSecret` with Client ID and Client Secret of OAuth 2.0, the API Key and
   API Key Secret of OAuth 1.0a don't work
3. If you need an email, request the `users.email` scope. When you set `scope`, it replaces the default one:

```php
'twitter' => [
    'applicationId' => '',
    'applicationSecret' => '',
    'scope' => ['tweet.read', 'users.read', 'users.email'],
],
```

Access tokens of OAuth1 that you stored before don't work with the new provider.

# Steam (OpenID) requires a session

The callback is accepted only once and only in the session that started the login:

- `makeAuthUrl()` and `getAccessTokenByRequestParameters()` must use the same session
- pass all parameters of the callback, including `openid_return_to`, to `getAccessTokenByRequestParameters()`
- logins started before the upgrade must be restarted

If your application has no sessions, use the `stateless` option,
[read about its risks](/openid.html#protection-against-csrf-and-replay).

For custom providers that extend `SocialConnect\OpenID\AbstractProvider`: `getOpenIdUrl()` must return a URL that is
discovered to the same endpoint as `openid_op_endpoint` in the callback.

# OpenID Connect validates ID token

ID tokens with an unexpected issuer, issued for another client ID or signed with an algorithm other than
`RS256`/`RS384`/`RS512` are rejected with `SocialConnect\OpenIDConnect\Exception\InvalidJWT`.

- If you pass tokens from a mobile application to `createAccessToken()`, they must be issued for the same client ID
  as `applicationId` of the provider
- Custom providers that override `discover()` must return `issuer` in addition to `jwks_uri`

# User: gender instead of sex

| 3.x                | 4.x                   |
|--------------------|-----------------------|
| `getSex()`         | `getGender()`         |
| `setSex()`         | `setGender()`         |
| `User::SEX_MALE`   | `User::GENDER_MALE`   |
| `User::SEX_FEMALE` | `User::GENDER_FEMALE` |

`getSex()` and `setSex()` still work, but trigger a deprecation. The `SEX_*` constants were removed.

There is a new value `User::GENDER_OTHER`, check that your code and database accept it.

# Native types

All properties, parameters, return values and constants have native types now. If you only use built-in providers,
check these changes:

- user identifiers are always strings
- malformed responses of providers are reported as `InvalidAccessToken` or `InvalidResponse`

If you have your own classes, their signatures must be compatible.

Session:

```php
class MySession implements \SocialConnect\Provider\Session\SessionInterface
{
    public function get(string $key): mixed { /* ... */ }

    public function set(string $key, mixed $value): void { /* ... */ }

    public function delete(string $key): void { /* ... */ }
}
```

Provider:

```php
class MyProvider extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'my-provider';

    public function getBaseUri(): string { /* ... */ }

    public function getAuthorizeUri(): string { /* ... */ }

    public function getRequestTokenUri(): string { /* ... */ }

    public function getName(): string
    {
        return self::NAME;
    }

    public function getIdentity(\SocialConnect\Provider\AccessTokenInterface $accessToken): \SocialConnect\Common\Entity\User
    {
        /* ... */
    }
}
```

- Redeclared properties must have the same type, for example `protected array $scope = [];`
- `$consumer`, `$httpStack` and `$session` of providers are `readonly`
- `FactoryInterface` and `AccessTokenInterface` have types too
- `SocialConnect\OAuth1\Util::urlencodeRFC3986()` accepts only scalars, use `urlencodeArrayRFC3986()` for arrays
