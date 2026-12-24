---
layout: page
title: OpenID
parent: Architecture
sidebar_label: OpenID
nav_order: 7
---

`socialconnect/openid` package implements OpenID protocol and provide interfaces and abstract classes that 
allow developers to easily create OpenID clients.

- OpenID v1 (1.1) (WIP!) [Specification](https://openid.net/specs/openid-authentication-1_1.html)
- OpenID v2 [Specification](http://openid.net/specs/openid-authentication-2_0.html)

## Installation

This package is a part of `socialconnect/auth`, you can install it via composer:

```sh
$ composer require socialconnect/auth:^4.0
```

## Supported providers

Library has built in support for the following providers:

| Adapter Unique Name             | API Version  |
|---------------------------------|--------------|
| [Steam](/providers.html#steam)  |              |

## Protection against CSRF and replay

`makeAuthUrl()` stores a random `state` in the session and adds it to `openid.return_to`. The callback is accepted only
once and only in the session that started the login, so both steps must use the same session.

Pass all parameters of the callback, including `openid_return_to`, to `getAccessTokenByRequestParameters()`.

If your application has no sessions, you can disable this check with the `stateless` option:

```php
'steam' => [
    'applicationId' => '',
    'options' => [
        'stateless' => true,
    ],
],
```

In this mode the library doesn't protect you from login CSRF or from reuse of the callback URL while its nonce is fresh
(60 seconds), you must do it in your application.
