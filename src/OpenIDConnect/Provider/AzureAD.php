<?php

declare(strict_types=1);

namespace SocialConnect\OpenIDConnect\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\OpenIDConnect\AbstractProvider;
use SocialConnect\Common\HttpStack;
use SocialConnect\Provider\Session\SessionInterface;

class AzureAD extends AbstractProvider
{
    public const string NAME = 'azure-ad';
    public const string MS_GRAPH_API = 'https://graph.microsoft.com';

    private readonly string $baseUri;

    public function __construct(HttpStack $httpStack, SessionInterface $session, array $parameters)
    {
        if (!isset($parameters['directoryId'])) {
            throw new \InvalidArgumentException('There is no "baseUri" given in the configuration');
        }

        $this->baseUri = sprintf("https://login.microsoftonline.com/%s/", $parameters['directoryId']);

        parent::__construct($httpStack, $session, $parameters);
    }

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return $this->baseUri;
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return $this->baseUri . 'oauth2/v2.0/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return $this->baseUri . 'oauth2/v2.0/token';
    }

    /**
     * {@inheritdoc}
     */
    public function getOpenIdUrl(): string
    {
        return $this->baseUri . 'v2.0/.well-known/openid-configuration';
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * Multi-tenant directories (common, organizations) return a template instead of the real issuer
     *
     * {@inheritdoc}
     */
    protected function getExpectedIssuer(array $payload): string
    {
        $issuer = parent::getExpectedIssuer($payload);

        if (!str_contains($issuer, '{tenantid}')) {
            return $issuer;
        }

        $tenantId = $payload['tid'] ?? null;
        if (!is_string($tenantId) || $tenantId === '') {
            throw new InvalidJWT('tid (Tenant ID) claim is required to validate the issuer');
        }

        return str_replace('{tenantid}', $tenantId, $issuer);
    }

    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        if ($accessToken) {
            $headers['Authorization'] = 'Bearer ' . $accessToken->getToken();
        }
    }

    /**
     * {@inheritdoc}
     */
    public function extractIdentity(AccessTokenInterface $accessToken): User
    {
        $hydrator = new ArrayHydrator([
            'sub' => 'id',
            'name' => 'username',
            'email' => 'email'
        ]);

        $user = $hydrator->hydrate(new User(), $this->getJwtPayload($accessToken));

        return $user;
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        return $this->extractIdentity($accessToken);
    }

    /**
     * {@inheritdoc}
     */
    public function getScopeInline(): string
    {
        return implode(' ', $this->scope);
    }
}
