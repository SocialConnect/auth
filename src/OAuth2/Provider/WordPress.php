<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Common\Entity\User;

class WordPress extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'wordpress';

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://public-api.wordpress.com/rest/v1/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://public-api.wordpress.com/oauth2/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://public-api.wordpress.com/oauth2/token';
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * {@inheritDoc}
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        if ($accessToken) {
            $headers['Authorization'] = "Bearer {$accessToken->getToken()}";
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'me/', [], $accessToken);

        $hydrator = new ArrayHydrator([
            'ID' => 'id',
            'avatar_URL' => 'pictureURL',
        ]);

        return $hydrator->hydrate(new User(), $response);
    }
}
