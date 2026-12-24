<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 * @author: Bogdan Popa https://github.com/icex <bogdan@pixelwattstudio.com>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AccessToken;

class Yahoo extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'yahoo';

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://social.yahooapis.com/v1/';
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthorizeUri(): string
    {
        return 'https://api.login.yahoo.com/oauth2/request_auth';
    }

    /**
     * {@inheritdoc}
     */
    public function getRequestTokenUri(): string
    {
        return 'https://api.login.yahoo.com/oauth2/get_token';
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

        $result = json_decode($body, true);
        if (is_array($result) && $result) {
            $token = new AccessToken($result);
            $token->setUserId((string) $result['xoauth_yahoo_guid']);

            return $token;
        }

        throw new InvalidAccessToken('AccessToken is not a valid JSON');
    }

    /**
     * {@inheritDoc}
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        $query['format'] = 'json';

        if ($accessToken) {
            $headers['Authorization'] = "Bearer {$accessToken->getToken()}";
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', "user/{$accessToken->getUserId()}/profile", [], $accessToken);

        $result = $response['profile'];

        if (isset($result['image'])) {
            $result['image'] = $result['image']['imageUrl'];
        }

        if (isset($result['emails'])) {
            // first one should do it, should be the default one
            $email = reset($result['emails']);
            $result['email'] = $email['handle'];
        }

        if (isset($result['ims'])) {
            $username = reset($result['ims']);
            $result['username'] = $username['handle'];
        }

        // Yahoo splits birthday into birthdate (month/day) and birthYear
        if (isset($result['birthdate'], $result['birthYear'])) {
            $result['birthday'] = "{$result['birthdate']}/{$result['birthYear']}";
        }

        $hydrator = new ArrayHydrator([
            'guid'       => 'id',
            'image'      => 'pictureURL',
            'email'      => 'email',
            'givenName'  => 'firstname',
            'familyName' => 'lastname',
            'username'   => 'username',
            'gender'     => static function ($value, User $user) {
                switch (strtolower((string) $value)) {
                    case 'm':
                    case 'male':
                        $user->setGender(User::GENDER_MALE);
                        break;
                    case 'f':
                    case 'female':
                        $user->setGender(User::GENDER_FEMALE);
                        break;
                    default:
                        $user->setGender(null);
                        break;
                }
            },
            'birthday'   => static function ($value, User $user) {
                $user->setBirthday(\DateTime::createFromFormat('!m/d/Y', $value) ?: null);
            },
        ]);

        return $hydrator->hydrate(new User(), $result);
    }
}
