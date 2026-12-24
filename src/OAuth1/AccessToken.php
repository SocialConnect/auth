<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth1;

use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;

class AccessToken extends \SocialConnect\OAuth1\Token implements AccessTokenInterface
{
    protected ?string $userId = null;

    protected ?string $screenName = null;

    public function __construct(array $token)
    {
        if (!is_string($token['oauth_token'] ?? null)) {
            throw new InvalidAccessToken(
                'API returned data without oauth_token field'
            );
        }

        if (!is_string($token['oauth_token_secret'] ?? null)) {
            throw new InvalidAccessToken(
                'API returned data without oauth_token_secret field'
            );
        }

        parent::__construct($token['oauth_token'], $token['oauth_token_secret']);

        if (isset($token['user_id'])) {
            $this->userId = (string) $token['user_id'];
        }

        if (isset($token['screen_name'])) {
            $this->screenName = (string) $token['screen_name'];
        }
    }

    /**
     * @param string $userId
     */
    public function setUserId(string $userId): void
    {
        $this->userId = $userId;
    }

    /**
     * @return string|null
     */
    public function getUserId(): ?string
    {
        return $this->userId;
    }

    /**
     * @return string|null
     */
    public function getScreenName(): ?string
    {
        return $this->screenName;
    }

    /**
     * @return string
     */
    public function getToken(): string
    {
        // It's a key, not a secret
        return $this->key;
    }

    /**
     * @return int|null
     */
    public function getExpires(): ?int
    {
        // @todo support
        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function getEmail(): ?string
    {
        return null;
    }
}
