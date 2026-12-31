<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AbstractProvider;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
use SocialConnect\Provider\Exception\InvalidResponse;

/**
 * @link https://anyoauth.com/integrations/
 */
class AnyOAuth extends AbstractProvider
{
    public const string NAME = 'anyoauth';

    /**
     * AnyOAuth requires PKCE with the S256 challenge method
     */
    protected bool $pkce = true;

    /**
     * Upstream providers AnyOAuth can broker
     *
     * @var array<int, string>
     */
    private const array UPSTREAM_PROVIDERS = ['google', 'github', 'email'];

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://api.anyoauth.com/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://api.anyoauth.com/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://api.anyoauth.com/v1/token';
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * {@inheritdoc}
     */
    public function getScopeInline(): string
    {
        return implode(' ', $this->scope);
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthUrlParameters(): array
    {
        $parameters = parent::getAuthUrlParameters();
        $parameters['provider'] = $this->getUpstreamProvider();

        return $parameters;
    }

    /**
     * {@inheritdoc}
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        $headers['Accept'] = 'application/json';

        if ($accessToken) {
            $headers['Authorization'] = "Bearer {$accessToken->getToken()}";
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'v1/profile', [], $accessToken);

        if (!isset($response['subject']) || !is_string($response['subject']) || trim($response['subject']) === '') {
            throw new InvalidResponse('API response without a valid subject');
        }

        $hydrator = new ArrayHydrator([
            'subject' => 'id',
            'name' => 'fullname',
            'username' => 'username',
            'email' => 'email',
            'emailVerified' => 'emailVerified',
            'avatarUrl' => 'pictureURL',
        ]);

        /** @var User $user */
        $user = $hydrator->hydrate(new User(), $response);

        if ($user->fullname === null || $user->fullname === '') {
            $user->fullname = $user->username ?: $user->email;
        }

        return $user;
    }

    /**
     * Resolve the optional "provider" option (google, github or email), defaulting to google.
     *
     * @return string
     * @throws InvalidProviderConfiguration
     */
    private function getUpstreamProvider(): string
    {
        $provider = $this->options['provider'] ?? null;

        if ($provider === null || $provider === '') {
            return 'google';
        }

        if (!is_string($provider) || !in_array(strtolower(trim($provider)), self::UPSTREAM_PROVIDERS, true)) {
            throw new InvalidProviderConfiguration(
                "Option 'provider' for 'anyoauth' provider must be one of: " . implode(', ', self::UPSTREAM_PROVIDERS)
            );
        }

        return strtolower(trim($provider));
    }
}
