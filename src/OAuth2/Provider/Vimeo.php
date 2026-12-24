<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\Common\Entity\User;
use SocialConnect\Common\Exception\Unsupported;

class Vimeo extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'vimeo';

    protected ?User $user = null;

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://api.vimeo.com/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://api.vimeo.com/oauth/authorize';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://api.vimeo.com/oauth/access_token';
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
    public function parseToken(string $body): AccessToken
    {
        if (empty($body)) {
            throw new InvalidAccessToken('Provider response with empty body');
        }

        $response = json_decode($body, true);
        if (is_array($response) && $response) {
            $token = new AccessToken($response);

            // Vimeo return User on get Access Token Request (looks like to protect round trips)
            if (isset($response['user'])) {
                $hydrator = new ArrayHydrator([
                    'name' => 'fullname',
                ]);

                $this->user = $hydrator->hydrate(new User(), $response['user']);
                $this->user->id = str_replace('/users/', '', $response['user']['uri']);

                $token->setUserId((string) $this->user->id);
            }

            return $token;
        }

        throw new InvalidAccessToken('AccessToken is not a valid JSON');
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        if (!$this->user) {
            throw new Unsupported('Vimeo returns the user only together with a new access token');
        }

        return $this->user;
    }
}
