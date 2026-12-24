<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2;

use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;

class AccessToken implements AccessTokenInterface
{
    protected string $token;

    protected ?string $refreshToken = null;

    protected ?int $expires = null;

    protected ?string $uid = null;

    protected ?string $email = null;

    /**
     * @param array $token
     * @throws InvalidAccessToken
     */
    public function __construct(array $token)
    {
        if (!isset($token['access_token'])) {
            throw new InvalidAccessToken(
                'API returned data without access_token field'
            );
        }

        if (!is_string($token['access_token'])) {
            throw new InvalidAccessToken('access_token value must be a string');
        }

        $this->token = $token['access_token'];

        // Show preference to 'expires_in' since it is defined in RFC6749 Section 5.1.
        // Defer to 'expires' if it is provided instead.
        if (isset($token['expires_in'])) {
            if (!is_numeric($token['expires_in'])) {
                throw new InvalidAccessToken('expires_in value must be an integer');
            }

            $this->expires = $token['expires_in'] != 0 ? time() + (int) $token['expires_in'] : 0;
        } elseif (!empty($token['expires'])) {
            if (!is_numeric($token['expires'])) {
                throw new InvalidAccessToken('expires value must be an integer');
            }

            // Some providers supply the seconds until expiration rather than
            // the exact timestamp. Take a best guess at which we received.
            $expires = (int) $token['expires'];
            if (!$this->isExpirationTimestamp($expires)) {
                $expires += time();
            }

            $this->expires = $expires;
        }

        $this->uid = self::getOptionalString($token, 'user_id');
        $this->refreshToken = self::getOptionalString($token, 'refresh_token');
        $this->email = self::getOptionalString($token, 'email');
    }

    /**
     * @param array $token
     * @param string $field
     * @return string|null
     * @throws InvalidAccessToken
     */
    private static function getOptionalString(array $token, string $field): ?string
    {
        if (!isset($token[$field])) {
            return null;
        }

        if (!is_scalar($token[$field])) {
            throw new InvalidAccessToken("{$field} value must be a scalar");
        }

        return (string) $token[$field];
    }

    /**
     * Check if a value is an expiration timestamp or second value.
     *
     * @param integer $value
     * @return bool
     */
    protected function isExpirationTimestamp(int $value): bool
    {
        // If the given value is larger than the original OAuth 2 draft date,
        // assume that it is meant to be a (possible expired) timestamp.
        $oauth2InceptionDate = 1349067600; // 2012-10-01
        return ($value > $oauth2InceptionDate);
    }

    /**
     * @return string
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * @param string $uid
     */
    public function setUserId(string $uid): void
    {
        $this->uid = $uid;
    }

    /**
     * @param string $email
     */
    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    /**
     * @return string|null
     */
    public function getUserId(): ?string
    {
        return $this->uid;
    }

    /**
     * @return int|null
     */
    public function getExpires(): ?int
    {
        return $this->expires;
    }

    /**
     * @return string|null
     */
    public function getRefreshToken(): ?string
    {
        return $this->refreshToken;
    }

    /**
     * @return string|null
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }
}
