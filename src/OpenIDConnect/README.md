OpenIDConnect Component
=======================

[![Packagist](https://img.shields.io/packagist/v/socialconnect/openid-connect.svg?style=flat-square)](https://packagist.org/packages/socialconnect/openid-connect)
[![License](http://img.shields.io/packagist/l/SocialConnect/openid-connect.svg?style=flat-square)](https://github.com/SocialConnect/openid-connect/blob/master/LICENSE)

OpenID-Connect client implementation for `socialconnect/auth` project.

## [Auth](https://socialconnect.lowl.io/) :: [Documentation](https://socialconnect.lowl.io/openid-connect.html) :: [Demo](https://sc.lowl.io/)

## Supported providers

| Adapter Unique Name             | API Version  |
|---------------------------------|--------------|
| Google                          |              |

## ID token validation

`getAccessTokenByRequestParameters()`, `parseToken()` and `createAccessToken()` accept an ID token only when:

- it's signed by a key of the provider with `RS256`, `RS384` or `RS512`;
- `iss` is equal to the issuer of the provider;
- `aud` contains your `applicationId`, and `azp` is equal to it when there are several audiences.

Otherwise, an exception is thrown. Tokens issued for another client ID, including your own mobile application, are rejected:
configure a separate provider instance with that client ID to accept them.

If you override `discover()` in your own provider, the result must contain both `issuer` and `jwks_uri`.

### License

This project is open-sourced software licensed under the MIT License.

See the [LICENSE](LICENSE) file for more information.
