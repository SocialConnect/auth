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

class DigitalOcean extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'digital-ocean';

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://api.digitalocean.com/v2/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://cloud.digitalocean.com/v1/oauth/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://cloud.digitalocean.com/v1/oauth/token';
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
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'account', [], $accessToken);

        $hydrator = new ArrayHydrator([
            'uuid' => 'id',
        ]);

        return $hydrator->hydrate(new User(), $response['account']);
    }
}
