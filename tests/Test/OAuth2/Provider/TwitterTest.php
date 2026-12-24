<?php
/**
 * SocialConnect project
 * @author: Andreas Heigl https://github.com/heiglandreas <andreas@heigl.org>
 */

namespace Test\OAuth2\Provider;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\OAuth2\Provider\Twitter;
use SocialConnect\Provider\Exception\InvalidResponse;
use SocialConnect\Provider\Session\Session;

class TwitterTest extends AbstractProviderTestCase
{
    /**
     * @return string
     */
    protected function getProviderClassName()
    {
        return Twitter::class;
    }

    /**
     * {@inheritDoc}
     */
    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'data' => [
                    'id' => '12345',
                    'name' => 'Dmitry Patsura',
                    'username' => 'ovr',
                    'profile_image_url' => 'https://pbs.twimg.com/1.jpg',
                ],
            ])
        );
    }

    /**
     * @param array $configuration
     * @param RequestInterface|null $request Request that was sent by the provider
     */
    private function createTwitter(array $configuration, ResponseInterface $response, ?RequestInterface &$request = null): Twitter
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

        return new Twitter(
            $this->getHttpStackMock($client),
            $session,
            $configuration + [
                'redirectUri' => 'http://localhost:8000/${provider}/',
                'applicationId' => 'id',
                'applicationSecret' => 'secret',
            ]
        );
    }

    public function testMakeAuthUrlWithPkceAndDefaultScope()
    {
        $url = $this->createTwitter([], $this->createResponse(null))->makeAuthUrl();
        parent::assertStringStartsWith('https://x.com/i/oauth2/authorize?', $url);

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        parent::assertSame('tweet.read users.read', $query['scope']);
        parent::assertSame('S256', $query['code_challenge_method']);
        parent::assertNotEmpty($query['code_challenge']);
    }

    public function testGetAccessTokenRequest()
    {
        $response = $this->createResponse(json_encode(['access_token' => 'token']));
        $token = $this->createTwitter([], $response, $request)->getAccessToken('code');

        parent::assertSame('token', $token->getToken());
        parent::assertSame('Basic ' . base64_encode('id:secret'), $request->getHeaderLine('Authorization'));

        parse_str((string) $request->getBody(), $body);
        parent::assertSame(
            [
                'code' => 'code',
                'grant_type' => 'authorization_code',
                'redirect_uri' => 'http://localhost:8000/twitter/',
                'code_verifier' => 'verifier',
            ],
            $body
        );
    }

    public function testRefreshAccessTokenRequest()
    {
        $response = $this->createResponse(json_encode(['access_token' => 'token']));
        $this->createTwitter([], $response, $request)->refreshAccessToken('refresh');

        parent::assertSame('Basic ' . base64_encode('id:secret'), $request->getHeaderLine('Authorization'));

        parse_str((string) $request->getBody(), $body);
        parent::assertSame(['refresh_token' => 'refresh', 'grant_type' => 'refresh_token'], $body);
    }

    public function testGetAccessTokenResponseInternalServerErrorFail()
    {
        $this->expectException(InvalidResponse::class);
        $this->expectExceptionMessage('API response with error code');

        $this->createTwitter([], $this->createResponse(null, 500))->getAccessToken('XXXXXXXXXXXX');
    }

    public function testGetIdentityWithoutEmail()
    {
        $user = $this->createTwitter([], $this->getTestResponseForGetIdentity(), $request)
            ->getIdentity(new AccessToken(['access_token' => '123456789']));

        parent::assertInstanceOf(User::class, $user);
        parent::assertSame('12345', $user->id);
        parent::assertSame('Dmitry Patsura', $user->fullname);
        parent::assertSame('ovr', $user->username);
        parent::assertSame('https://pbs.twimg.com/1.jpg', $user->pictureURL);
        parent::assertNull($user->email);
        parent::assertFalse($user->emailVerified);

        parent::assertSame('/2/users/me', $request->getUri()->getPath());
        parent::assertSame('Bearer 123456789', $request->getHeaderLine('Authorization'));
        parent::assertStringNotContainsString('123456789', $request->getUri()->getQuery());
        parent::assertStringNotContainsString('confirmed_email', $request->getUri()->getQuery());
    }

    public function testGetIdentityWithEmail()
    {
        $response = $this->createResponse(
            json_encode(['data' => ['id' => '12345', 'confirmed_email' => 'user@example.com']])
        );
        $user = $this->createTwitter(['scope' => ['tweet.read', 'users.read', 'users.email']], $response, $request)
            ->getIdentity(new AccessToken(['access_token' => '123456789']));

        parent::assertStringContainsString('confirmed_email', $request->getUri()->getQuery());
        parent::assertSame('user@example.com', $user->email);
        parent::assertTrue($user->emailVerified);
    }

    public function testGetIdentityWithoutData()
    {
        $this->expectException(InvalidResponse::class);
        $this->expectExceptionMessage('API response without user data');

        $this->createTwitter([], $this->createResponse(json_encode(['errors' => [['title' => 'Forbidden']]])))
            ->getIdentity(new AccessToken(['access_token' => '123456789']));
    }
}
