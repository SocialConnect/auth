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

class GitLab extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'gitlab';

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://gitlab.com/api/v4/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://gitlab.com/oauth/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://gitlab.com/oauth/token';
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * @return string
     */
    public function getScopeInline(): string
    {
        return implode('+', $this->scope);
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'user', [], $accessToken);

        $hydrator = new ArrayHydrator([
            'id' => 'id',
            'name' => 'fullname',
            'username' => 'username',
            'avatar_url' => 'pictureURL'
        ]);

        return $hydrator->hydrate(new User(), $response);
    }
}
