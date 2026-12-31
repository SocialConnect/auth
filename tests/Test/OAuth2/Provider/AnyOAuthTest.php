<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OAuth2\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\Auth\CollectionFactory;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\OAuth2\Provider\AnyOAuth;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
use SocialConnect\Provider\Exception\InvalidResponse;
use SocialConnect\Provider\Session\Session;

class AnyOAuthTest extends AbstractProviderTestCase
{
    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return AnyOAuth::class;
    }

    /**
     * {@inheritdoc}
     */
    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'subject' => 'usr_12345',
                'name' => 'Dmitry Patsura',
                'username' => 'ovr',
                'email' => 'talk@dmtry.me',
                'emailVerified' => true,
                'avatarUrl' => 'https://example.com/avatar.png',
            ])
        );
    }

    /**
     * @param array $configuration
     * @param ResponseInterface $response
     * @param RequestInterface|null $request
     * @return AnyOAuth
     */
    private function createAnyOAuth(array $configuration, ResponseInterface $response, ?RequestInterface &$request = null): AnyOAuth
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('sendRequest')->willReturnCallback(
            static function (RequestInterface $sent) use (&$request, $response) {
                $request = $sent;

                return $response;
            }
        );

        $session = self::createStub(Session::class);
        $session->method('get')->willReturnCallback(
            static fn ($key) => $key === 'code_verifier' ? 'verifier' : null
        );

        return new AnyOAuth(
            $this->getHttpStackMock($client),
            $session,
            $configuration + [
                'redirectUri' => 'http://localhost:8000/${provider}/',
                'applicationId' => 'id',
                'applicationSecret' => 'secret',
            ]
        );
    }

    public function testMakeAuthUrlWithPkceAndDefaultProvider()
    {
        $url = $this->createAnyOAuth([], $this->createResponse(null))->makeAuthUrl();
        parent::assertStringStartsWith('https://api.anyoauth.com/authorize?', $url);

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        parent::assertSame('code', $query['response_type']);
        parent::assertSame('id', $query['client_id']);
        parent::assertSame('http://localhost:8000/anyoauth/', $query['redirect_uri']);
        parent::assertSame('google', $query['provider']);
        parent::assertSame('S256', $query['code_challenge_method']);
        parent::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $query['code_challenge']);
        parent::assertNotEmpty($query['state']);
        parent::assertArrayNotHasKey('code_verifier', $query);
    }

    #[DataProvider('configuredProviderProvider')]
    public function testMakeAuthUrlWithConfiguredProvider(string $provider)
    {
        $url = $this->createAnyOAuth(
            ['options' => ['provider' => $provider]],
            $this->createResponse(null)
        )->makeAuthUrl();

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        parent::assertSame($provider, $query['provider']);
    }

    public static function configuredProviderProvider(): array
    {
        return [
            ['github'],
            ['email'],
            ['google'],
        ];
    }

    public function testMakeAuthUrlRejectsUnknownProvider()
    {
        $this->expectException(InvalidProviderConfiguration::class);
        $this->expectExceptionMessage("Option 'provider' for 'anyoauth' provider must be one of: google, github, email");

        $this->createAnyOAuth(
            ['options' => ['provider' => 'facebook']],
            $this->createResponse(null)
        )->makeAuthUrl();
    }

    public function testMakeAuthUrlRejectsNonStringProvider()
    {
        $this->expectException(InvalidProviderConfiguration::class);

        $this->createAnyOAuth(
            ['options' => ['provider' => ['github']]],
            $this->createResponse(null)
        )->makeAuthUrl();
    }

    public function testGetAccessTokenRequest()
    {
        $response = $this->createResponse(json_encode([
            'access_token' => 'token',
            'token_type' => 'Bearer',
            'expires_in' => 900,
            'scope' => 'profile',
        ]));

        $token = $this->createAnyOAuth([], $response, $request)->getAccessToken('code');

        parent::assertSame('token', $token->getToken());
        parent::assertSame('https://api.anyoauth.com/v1/token', (string) $request->getUri());
        parent::assertSame('POST', $request->getMethod());
        parent::assertSame('application/x-www-form-urlencoded', $request->getHeaderLine('Content-Type'));

        parse_str((string) $request->getBody(), $body);
        parent::assertSame(
            [
                'client_id' => 'id',
                'client_secret' => 'secret',
                'code' => 'code',
                'grant_type' => 'authorization_code',
                'redirect_uri' => 'http://localhost:8000/anyoauth/',
                'code_verifier' => 'verifier',
            ],
            $body
        );
    }

    public function testCollectionFactoryRegistration()
    {
        $factory = new CollectionFactory();

        parent::assertTrue($factory->has('anyoauth'));
        parent::assertTrue($factory->has('AnyOAuth'));

        $provider = $factory->factory('anyoauth', [
            'redirectUri' => 'http://localhost:8000/${provider}/',
            'applicationId' => 'id',
            'applicationSecret' => 'secret',
        ], $this->getService());

        parent::assertInstanceOf(AnyOAuth::class, $provider);
    }

    public function testGetAccessTokenResponseInternalServerErrorFail()
    {
        $this->expectException(InvalidResponse::class);
        $this->expectExceptionMessage('API response with error code');

        $client = $this->mockClientResponse(null, 500);
        $session = $this->mockSession(['verifier', 'device_id']);

        $this->getProvider($client, $session)->getAccessToken('XXXXXXXXXXXX');
    }

    public function testGetIdentityMapping()
    {
        $user = $this->createAnyOAuth([], $this->getTestResponseForGetIdentity(), $request)
            ->getIdentity(new AccessToken(['access_token' => '123456789']));

        parent::assertInstanceOf(User::class, $user);
        parent::assertSame('usr_12345', $user->id);
        parent::assertSame('Dmitry Patsura', $user->fullname);
        parent::assertSame('ovr', $user->username);
        parent::assertSame('talk@dmtry.me', $user->email);
        parent::assertTrue($user->emailVerified);
        parent::assertSame('https://example.com/avatar.png', $user->pictureURL);

        parent::assertSame('GET', $request->getMethod());
        parent::assertSame('/v1/profile', $request->getUri()->getPath());
        parent::assertSame('', $request->getUri()->getQuery());
        parent::assertSame('Bearer 123456789', $request->getHeaderLine('Authorization'));
        parent::assertSame('application/json', $request->getHeaderLine('Accept'));
    }

    #[DataProvider('fullnameFallbackProvider')]
    public function testGetIdentityFullnameFallback(?string $username, ?string $email, ?string $expectedFullname)
    {
        $response = $this->createResponse(json_encode([
            'subject' => 'usr_12345',
            'name' => null,
            'username' => $username,
            'email' => $email,
            'emailVerified' => false,
            'avatarUrl' => null,
        ]));

        $user = $this->createAnyOAuth([], $response)
            ->getIdentity(new AccessToken(['access_token' => '123456789']));

        parent::assertSame($expectedFullname, $user->fullname);
        parent::assertFalse($user->emailVerified);
        parent::assertNull($user->pictureURL);
    }

    public static function fullnameFallbackProvider(): array
    {
        return [
            ['ovr', null, 'ovr'],
            [null, 'talk@dmtry.me', 'talk@dmtry.me'],
            [null, null, null],
        ];
    }

    #[DataProvider('invalidProfileProvider')]
    public function testGetIdentityRejectsInvalidSubject(array $profile)
    {
        $this->expectException(InvalidResponse::class);
        $this->expectExceptionMessage('API response without a valid subject');

        $this->createAnyOAuth([], $this->createResponse(json_encode($profile)))
            ->getIdentity(new AccessToken(['access_token' => '123456789']));
    }

    public static function invalidProfileProvider(): array
    {
        return [
            'missing subject' => [['name' => 'No Subject', 'email' => 'user@example.com']],
            'empty subject' => [['subject' => '']],
            'whitespace subject' => [['subject' => '   ']],
            'non-string subject' => [['subject' => 12345]],
        ];
    }
}
