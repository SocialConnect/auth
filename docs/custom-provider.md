---
layout: page
title: Custom provider
parent: Documentation
sidebar_label: Custom provider
nav_order: 5
---

If a service is not in the list of [supported providers](/providers.html), you can write your own provider and register it,
there is no need to fork the library:

1. Create a class that extends the abstract provider of the protocol that your service uses.
2. Register the class in `CollectionFactory`.
3. Add configuration for it and use it like any built-in provider.

| Protocol       | Class to extend                                 | Example to look at                              |
|----------------|-------------------------------------------------|-------------------------------------------------|
| OAuth2         | `\SocialConnect\OAuth2\AbstractProvider`        | `\SocialConnect\OAuth2\Provider\GitHub`         |
| OpenID Connect | `\SocialConnect\OpenIDConnect\AbstractProvider` | `\SocialConnect\OpenIDConnect\Provider\Google`  |
| OAuth1         | `\SocialConnect\OAuth1\AbstractProvider`        | `\SocialConnect\OAuth1\Provider\Trello`         |
| OpenID         | `\SocialConnect\OpenID\AbstractProvider`        | `\SocialConnect\OpenID\Provider\Steam`          |

If you are using Keycloak, you don't need a custom provider, there is a built-in one.

## OAuth2

```php
<?php

declare(strict_types=1);

namespace App\Auth;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AbstractProvider;
use SocialConnect\Provider\AccessTokenInterface;

class MyCompanyProvider extends AbstractProvider
{
    public const string NAME = 'mycompany';

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * Base URL of the API, $this->request() adds a path to it
     */
    public function getBaseUri(): string
    {
        return 'https://api.mycompany.com/';
    }

    /**
     * Page where the user is asked to grant access
     */
    public function getAuthorizeUri(): string
    {
        return 'https://mycompany.com/oauth/authorize';
    }

    /**
     * Endpoint that exchanges the code for an access token
     */
    public function getRequestTokenUri(): string
    {
        return 'https://mycompany.com/oauth/token';
    }

    /**
     * Scopes are joined by a comma by default, but the OAuth2 specification requires a space
     */
    public function getScopeInline(): string
    {
        return implode(' ', $this->scope);
    }

    /**
     * By default the access token is sent as the "access_token" query parameter, most APIs expect a header
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        if ($accessToken) {
            $headers['Authorization'] = "Bearer {$accessToken->getToken()}";
        }
    }

    /**
     * Load the user and map fields of the response to the User entity
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'user', [], $accessToken);

        $hydrator = new ArrayHydrator([
            // field in the response => property of the User
            'id' => 'id',
            'login' => 'username',
            'email' => 'email',
            'name' => 'fullname',
            // use a dot for nested fields
            'avatar.url' => 'pictureURL',
            // use a function when the value must be converted
            'gender' => static function ($value, User $user) {
                $user->setGender($value === 'm' ? User::GENDER_MALE : User::GENDER_FEMALE);
            },
        ]);

        return $hydrator->hydrate(new User(), $response);
    }
}
```

What else can be redeclared:

- `protected bool $pkce = true;` - enable PKCE, when the service supports or requires it.
- `parseToken()` - when the token endpoint returns something different from the standard JSON.
- `getAuthUrlParameters()` - when the authorization page needs additional parameters.

## OpenID Connect

A provider for OpenID Connect needs two more methods: `getOpenIdUrl()` and `extractIdentity()`. The signature, issuer and
audience of the ID token are verified by the library, issuer and keys are taken from the discovery document.

```php
<?php

declare(strict_types=1);

namespace App\Auth;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\OpenIDConnect\AbstractProvider;
use SocialConnect\Provider\AccessTokenInterface;

class MyCompanyOpenIDProvider extends AbstractProvider
{
    public const string NAME = 'mycompany-openid';

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * URL of the discovery document
     */
    public function getOpenIdUrl(): string
    {
        return 'https://id.mycompany.com/.well-known/openid-configuration';
    }

    public function getBaseUri(): string
    {
        return 'https://id.mycompany.com/';
    }

    /**
     * "authorization_endpoint" from the discovery document
     */
    public function getAuthorizeUri(): string
    {
        return 'https://id.mycompany.com/authorize';
    }

    /**
     * "token_endpoint" from the discovery document
     */
    public function getRequestTokenUri(): string
    {
        return 'https://id.mycompany.com/token';
    }

    /**
     * The "openid" scope is required by the specification
     */
    public function getScopeInline(): string
    {
        return implode(' ', array_unique(['openid', ...$this->scope]));
    }

    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        if ($accessToken) {
            $headers['Authorization'] = "Bearer {$accessToken->getToken()}";
        }
    }

    /**
     * Get the user from the ID token, without a request to the server
     */
    public function extractIdentity(AccessTokenInterface $accessToken): User
    {
        return $this->hydrateUser($this->getJwtPayload($accessToken));
    }

    /**
     * Get the user from "userinfo_endpoint"
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'userinfo', [], $accessToken);

        // Don't skip it, userinfo must belong to the user from the ID token
        $this->assertSameSubject($accessToken, $response['sub'] ?? null);

        return $this->hydrateUser($response);
    }

    private function hydrateUser(array $claims): User
    {
        $hydrator = new ArrayHydrator([
            'sub' => 'id',
            'preferred_username' => 'username',
            'given_name' => 'firstname',
            'family_name' => 'lastname',
            'name' => 'fullname',
            'email' => 'email',
            'email_verified' => 'emailVerified',
            'picture' => 'pictureURL',
        ]);

        return $hydrator->hydrate(new User(), $claims);
    }
}
```

## Register the provider

Create `CollectionFactory`, register your class and pass the factory as the last argument of `Service`. See
[installation](/installation.html) for how to create `$httpStack`.

```php
use App\Auth\MyCompanyProvider;

$collectionFactory = new \SocialConnect\Auth\CollectionFactory();
$collectionFactory->register(MyCompanyProvider::NAME, MyCompanyProvider::class);

$service = new \SocialConnect\Auth\Service(
    $httpStack,
    new \SocialConnect\Provider\Session\Session(),
    [
        'redirectUri' => 'http://sconnect.local/auth/cb/${provider}/',
        'provider' => [
            // the same name that is passed to getProvider()
            MyCompanyProvider::NAME => [
                'applicationId' => '',
                'applicationSecret' => '',
                'scope' => ['profile', 'email'],
            ],
        ],
    ],
    $collectionFactory
);

$provider = $service->getProvider(MyCompanyProvider::NAME);
header('Location: ' . $provider->makeAuthUrl());
```

`${provider}` inside `redirectUri` is replaced with the result of `getName()`, that's why it's better to use the same name
everywhere.

Built-in providers are still available. If you register a class with the name of a built-in provider, for example `github`,
your class will be used instead of it.

## Additional parameters

The whole configuration of the provider is passed to the constructor, so you can add your own parameters, for example when
the service is self-hosted:

```php
use SocialConnect\Common\HttpStack;
use SocialConnect\Provider\Session\SessionInterface;

class MyCompanyProvider extends AbstractProvider
{
    protected string $baseUrl;

    public function __construct(HttpStack $httpStack, SessionInterface $session, array $parameters)
    {
        parent::__construct($httpStack, $session, $parameters);

        // InvalidProviderConfiguration will be thrown when it's missing
        $this->baseUrl = rtrim($this->getRequiredStringParameter('baseUrl', $parameters), '/') . '/';
    }

    public function getBaseUri(): string
    {
        return $this->baseUrl;
    }

    // ...
}
```
