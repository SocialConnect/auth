<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth2\Provider;

use Psr\Http\Message\RequestInterface;
use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Common\Entity\User;
use SocialConnect\Provider\Exception\InvalidResponse;

/**
 * @link https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code
 */
class Twitter extends \SocialConnect\OAuth2\AbstractProvider
{
    public const string NAME = 'twitter';

    /**
     * PKCE is required by X
     */
    protected bool $pkce = true;

    /**
     * Minimal scopes that are required to request /users/me
     *
     * @var array
     */
    protected array $scope = [
        'tweet.read',
        'users.read',
    ];

    public function getBaseUri(): string
    {
        return 'https://api.x.com/2/';
    }

    public function getAuthorizeUri(): string
    {
        return 'https://x.com/i/oauth2/authorize';
    }

    public function getRequestTokenUri(): string
    {
        return 'https://api.x.com/2/oauth2/token';
    }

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
    protected function makeAccessTokenRequest(string $code): RequestInterface
    {
        return $this->withClientCredentials(parent::makeAccessTokenRequest($code));
    }

    /**
     * {@inheritdoc}
     */
    protected function makeRefreshAccessTokenRequest(string $refreshToken): RequestInterface
    {
        return $this->withClientCredentials(parent::makeRefreshAccessTokenRequest($refreshToken));
    }

    /**
     * X requires confidential clients to pass credentials by Basic authentication instead of the body
     */
    private function withClientCredentials(RequestInterface $request): RequestInterface
    {
        parse_str((string) $request->getBody(), $parameters);
        unset($parameters['client_id'], $parameters['client_secret']);

        return $request
            ->withHeader(
                'Authorization',
                'Basic ' . base64_encode($this->consumer->getKey() . ':' . $this->consumer->getSecret())
            )
            ->withBody($this->httpStack->createStream(http_build_query($parameters, '', '&')))
        ;
    }

    /**
     * {@inheritdoc}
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
        $fields = $this->getArrayOption('identity.fields', ['id', 'name', 'username', 'profile_image_url']);

        // This field is available only with the users.email scope
        if (in_array('users.email', $this->scope, true) && !in_array('confirmed_email', $fields, true)) {
            $fields[] = 'confirmed_email';
        }

        $response = $this->request(
            'GET',
            'users/me',
            [
                'user.fields' => implode(',', $fields),
            ],
            $accessToken
        );

        // X can return 200 with "errors" and without "data"
        if (!isset($response['data']) || !is_array($response['data'])) {
            throw new InvalidResponse('API response without user data');
        }

        $hydrator = new ArrayHydrator([
            'id' => 'id',
            'name' => 'fullname',
            'username' => 'username',
            'profile_image_url' => 'pictureURL',
            'confirmed_email' => static function ($value, User $user) {
                $user->email = $value;
                $user->emailVerified = true;
            },
        ]);

        /** @var User $user */
        $user = $hydrator->hydrate(new User(), $response['data']);

        return $user;
    }
}
