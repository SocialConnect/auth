---
layout: page
title: OpenID Connect
parent: Architecture
sidebar_label: OpenID Connect
nav_order: 8
---

`socialconnect/openid-connect` package implements OpenID Connect protocol and provide interfaces and abstract classes that 
allow developers to easily create OpenID Connect clients.

- OpenID Connect (1.0) [Specification](http://openid.net/specs/openid-connect-core-1_0.html#OpenID.Discovery)

Dependencies:

```
socialconnect/provider
socialconnect/oauth2
socialconnect/jwx
```

## Installation

This package is a part of `socialconnect/auth`, you can install it via composer:

```sh
$ composer require socialconnect/auth:^4.0
```

## Validation of ID token

ID token is accepted only when:

- it's signed with `RS256`, `RS384` or `RS512` by a key from JWKS of the provider
- `iss` matches the issuer of the provider
- `aud` contains your `applicationId`

Otherwise `SocialConnect\OpenIDConnect\Exception\InvalidJWT` is thrown. Google and Keycloak also check that `sub` of
userinfo is the same as in ID token.

## Supported providers

Library has built in support for the following providers:

| Adapter Unique Name             | API Version  |
|---------------------------------|--------------|
| Google                          |              |
| Apple                           |              |
| AzureAD                         |              |
| Keycloak                        |              |
