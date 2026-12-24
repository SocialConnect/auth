<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OpenIDConnect;

use SocialConnect\Common\Entity\User;
use SocialConnect\Common\Exception\InvalidArgumentException;
use SocialConnect\JWX\DecodeOptions;
use SocialConnect\JWX\JWKSet;
use SocialConnect\JWX\JWT;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Provider\Exception\InvalidResponse;

abstract class AbstractProvider extends \SocialConnect\OAuth2\AbstractProvider
{
    /**
     * JWKS contains public keys, HMAC must never be allowed here, otherwise anyone is able to sign a token by public key
     */
    private const array ID_TOKEN_ALGORITHMS = ['RS256', 'RS384', 'RS512'];

    private ?array $discoveryDocument = null;

    /**
     * Result must contain "issuer" and "jwks_uri", because both are required to validate ID token
     *
     * @return array
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function discover(): array
    {
        return $this->hydrateResponse(
            $this->executeRequest(
                $this->httpStack->createRequest('GET', $this->getOpenIdUrl())
            )
        );
    }

    private function getDiscoveryDocument(): array
    {
        return $this->discoveryDocument ??= $this->discover();
    }

    /**
     * @return JWKSet
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function getJWKSet(): JWKSet
    {
        $spec = $this->getDiscoveryDocument();

        if (!isset($spec['jwks_uri'])) {
            throw new \RuntimeException('Unknown jwks_uri inside OpenIDConnect specification');
        }

        $response = $this->executeRequest(
            $this->httpStack->createRequest('GET', $spec['jwks_uri'])
        );

        $result = $this->hydrateResponse($response);

        if (!isset($result['keys'])) {
            throw new InvalidResponse(
                'API response without "keys" key inside JSON',
                $response
            );
        }

        return new JWKSet($result);
    }

    /**
     * @return string
     */
    abstract public function getOpenIdUrl(): string;

    /**
     * {@inheritdoc}
     */
    public function getAuthUrlParameters(): array
    {
        $parameters = parent::getAuthUrlParameters();

        // special parameters only required for OpenIDConnect
        $parameters['client_id'] = $this->consumer->getKey();
        $parameters['redirect_uri'] = $this->getRedirectUrl();
        $parameters['response_type'] = 'code';
        // Optional field...
        //$parameters['response_mode'] = 'form_post';
        $parameters['scope'] = 'openid';

        return $parameters;
    }

    /**
     * {@inheritdoc}
     */
    public function parseToken(string $body): AccessToken
    {
        if (empty($body)) {
            throw new InvalidAccessToken('Provider response with empty body');
        }

        $result = json_decode($body, true);
        if (is_array($result) && $result) {
            $token = new AccessToken($result);
            $token->setJwt($this->decodeIdToken($token->getIdToken()));

            return $token;
        }

        throw new InvalidAccessToken('Provider response with not valid JSON');
    }

    /**
     * Extract data from JWT->payload and create User
     * In some providers it's possible to get email/emailVerified or another data from JWT
     * And due this fact it's not needed to do server request to get identity
     *
     * @param AccessTokenInterface $accessToken
     * @return User
     */
    abstract public function extractIdentity(AccessTokenInterface $accessToken): User;

    /**
     * @throws InvalidArgumentException when it's not an OpenIDConnect token
     * @throws InvalidAccessToken when the token was created without JWT
     */
    protected function getJwtPayload(AccessTokenInterface $accessToken): array
    {
        if (!$accessToken instanceof AccessToken) {
            throw new InvalidArgumentException(
                '$accessToken must be instance AccessToken'
            );
        }

        $jwt = $accessToken->getJwt();
        if (!$jwt) {
            throw new InvalidAccessToken('AccessToken does not contain JWT');
        }

        return $jwt->getPayload();
    }

    /**
     * {@inheritDoc}
     */
    public function createAccessToken(array $information): AccessToken
    {
        $token = new AccessToken($information);
        $token->setJwt($this->decodeIdToken($token->getIdToken()));

        return $token;
    }

    /**
     * Verify signature and claims of ID token
     *
     * @throws InvalidJWT
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    protected function decodeIdToken(string $idToken): JWT
    {
        $jwt = JWT::decode($idToken, $this->getJWKSet(), new DecodeOptions(self::ID_TOKEN_ALGORITHMS));

        $this->validateIdTokenClaims($jwt->getPayload());

        return $jwt;
    }

    /**
     * @link https://openid.net/specs/openid-connect-core-1_0.html#IDTokenValidation
     *
     * @throws InvalidJWT
     */
    protected function validateIdTokenClaims(array $payload): void
    {
        if (!isset($payload['iss']) || $payload['iss'] !== $this->getExpectedIssuer($payload)) {
            throw new InvalidJWT('iss (Issuer) claim does not match the expected issuer');
        }

        $clientId = $this->consumer->getKey();
        $audiences = (array) ($payload['aud'] ?? []);

        if (!in_array($clientId, $audiences, true)) {
            throw new InvalidJWT('aud (Audience) claim does not contain the client ID');
        }

        // With a single audience azp can legitimately differ, for example Google on Android
        if (count($audiences) > 1 && ($payload['azp'] ?? null) !== $clientId) {
            throw new InvalidJWT('azp (Authorized Party) claim does not match the client ID');
        }
    }

    /**
     * @param array $payload Payload of ID token, for providers where issuer depends on claims
     * @throws InvalidJWT
     */
    protected function getExpectedIssuer(array $payload): string
    {
        $issuer = $this->getDiscoveryDocument()['issuer'] ?? null;
        if (!is_string($issuer) || $issuer === '') {
            throw new InvalidJWT('Unknown issuer inside OpenIDConnect specification');
        }

        return $issuer;
    }

    /**
     * Access token can be issued for another user than ID token, that's why userinfo must be checked before usage
     *
     * @link https://openid.net/specs/openid-connect-core-1_0.html#UserInfoResponse
     *
     * @param AccessTokenInterface $accessToken
     * @param mixed $subject User identifier from userinfo response
     * @throws InvalidJWT
     */
    protected function assertSameSubject(AccessTokenInterface $accessToken, $subject): void
    {
        // Token without verified ID token, there is nothing to compare with
        if (!$accessToken instanceof AccessToken || !$accessToken->getJwt()) {
            return;
        }

        $expected = $accessToken->getJwt()->getPayload()['sub'] ?? null;

        if (!is_scalar($expected) || !is_scalar($subject) || (string) $expected !== (string) $subject) {
            throw new InvalidJWT('sub (Subject) claim does not match the subject of userinfo');
        }
    }
}
