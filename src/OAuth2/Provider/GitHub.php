<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Provider\Exception\InvalidResponse;
use SocialConnect\Common\Entity\User;

class GitHub extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'github';

    /**
     * @var array
     */
    protected array $options = [
        /**
         * GitHub store only unverified and public email inside User
         * It's not possible to fetch user with email in GraphQL (new api)
         * For now, there is only one way, additional request for it by user/email API entrypoint
         *
         * It's disabled by default in SocialConnect 1.x, but you can enable it from configuration :)
         */
        'fetch_emails' => false
    ];

    public function getBaseUri(): string
    {
        return 'https://api.github.com/';
    }

    public function getAuthorizeUri(): string
    {
        return 'https://github.com/login/oauth/authorize';
    }

    public function getRequestTokenUri(): string
    {
        return 'https://github.com/login/oauth/access_token';
    }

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

        parse_str($body, $token);

        if (!isset($token['access_token'])) {
            throw new InvalidAccessToken('Provider API returned an unexpected response');
        }

        return new AccessToken($token);
    }

    /**
     * {@inheritDoc}
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        if ($accessToken) {
            $headers['Authorization'] = "bearer {$accessToken->getToken()}";
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $response = $this->request('GET', 'user', [], $accessToken);

        $hydrator = new ArrayHydrator([
            'id' => 'id',
            'login' => 'username',
            'email' => 'email',
            'avatar_url' => 'pictureURL',
            'name' => 'fullname'
        ]);

        /** @var User $user */
        $user = $hydrator->hydrate(new User(), $response);

        if ($this->getBoolOption('fetch_emails', false)) {
            $primaryEmail = $this->getPrimaryEmail($accessToken);
            if ($primaryEmail) {
                $user->email = $primaryEmail['email'];
                $user->emailVerified = $primaryEmail['verified'];
            }
        }

        return $user;
    }

    /**
     * @param AccessTokenInterface $accessToken
     * @return array|null
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    protected function getPrimaryEmail(AccessTokenInterface $accessToken): ?array
    {
        $emails = $this->getEmails($accessToken);
        if ($emails) {
            foreach ($emails as $email) {
                if ($email['primary']) {
                    return $email;
                }
            }
        }

        return null;
    }

    /**
     * @param AccessTokenInterface $accessToken
     * @return array
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    protected function getEmails(AccessTokenInterface $accessToken): array
    {
        return $this->request('GET', 'user/emails', [], $accessToken);
    }
}
