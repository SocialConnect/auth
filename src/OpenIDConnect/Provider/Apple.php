<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 * @author Alexander Fedyashov <a@fedyashov.com>
 */
declare(strict_types=1);

namespace SocialConnect\OpenIDConnect\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\Common\Exception\InvalidArgumentException;
use SocialConnect\Common\Exception\Unsupported;
use SocialConnect\OpenIDConnect\AccessToken;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\OpenIDConnect\AbstractProvider;

/**
 * @link https://developer.apple.com/sign-in-with-apple/get-started/
 */
class Apple extends AbstractProvider
{
    const NAME = 'apple';

    /**
     * {@inheritdoc}
     */
    public function getOpenIdUrl(): string
    {
        throw new Unsupported('Apple does not support openid-configuration url');
    }

    /**
     * {@inheritDoc}
     */
    public function discover(): array
    {
        return [
            'jwks_uri' => 'https://appleid.apple.com/auth/keys'
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://appleid.apple.com/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://appleid.apple.com/auth/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://appleid.apple.com/auth/token';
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
    public function extractIdentity(AccessTokenInterface $accessToken): User
    {
        if (!$accessToken instanceof AccessToken) {
            throw new InvalidArgumentException(
                '$accessToken must be instance AccessToken'
            );
        }

        $jwt = $accessToken->getJwt();

        $hydrator = new ArrayHydrator([
            'sub' => 'id',
            'email' => 'email',
            // Apple can return it as a string: "true" or "false"
            'email_verified' => static function ($value, User $user) {
                $user->emailVerified = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            },
        ]);

        /** @var User $user */
        $user = $hydrator->hydrate(new User(), $jwt->getPayload());

        return $user;
    }

    /**
     * I didnt find any API
     *
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        return $this->extractIdentity($accessToken);
    }
}
