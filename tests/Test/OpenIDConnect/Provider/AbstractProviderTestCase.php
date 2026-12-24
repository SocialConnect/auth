<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Client\ClientInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\JWX\Exception\InvalidJWT as InvalidSignatureJWT;
use SocialConnect\JWX\JWK;
use SocialConnect\JWX\JWT;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\OpenIDConnect\AbstractProvider;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Provider\Session\SessionInterface;

abstract class AbstractProviderTestCase extends \Test\Provider\AbstractProviderTestCase
{
    private static ?\OpenSSLAsymmetricKey $privateKey = null;

    /**
     * @var string[] URLs requested by provider
     */
    protected array $requestedUrls = [];

    abstract protected function getIssuer(): string;

    private static function getPrivateKey(): \OpenSSLAsymmetricKey
    {
        return self::$privateKey ??= openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
    }

    private static function getJWK(): array
    {
        $rsa = openssl_pkey_get_details(self::getPrivateKey())['rsa'];

        return [
            'kid' => 'test-key',
            'kty' => 'RSA',
            'alg' => 'RS256',
            'n' => JWT::urlsafeB64Encode($rsa['n']),
            'e' => JWT::urlsafeB64Encode($rsa['e']),
        ];
    }

    /**
     * @param array $claims Null as value removes the claim
     */
    protected function createIdToken(array $claims = [], string $alg = 'RS256'): string
    {
        $payload = array_filter(
            $claims + [
                'iss' => $this->getIssuer(),
                'aud' => 'applicationId',
                'sub' => 'user-1',
                'iat' => time() - 10,
                'exp' => time() + 600,
            ],
            static fn ($value) => $value !== null
        );

            $data = JWT::urlsafeB64Encode(json_encode(['alg' => $alg, 'kid' => 'test-key']))
            . '.' . JWT::urlsafeB64Encode(json_encode($payload));

            if ($alg === 'HS256') {
                $signature = hash_hmac('SHA256', $data, (new JWK(self::getJWK()))->getPublicKey(), true);
            } else {
                openssl_sign($data, $signature, self::getPrivateKey(), 'SHA256');
            }

            return $data . '.' . JWT::urlsafeB64Encode($signature);
    }

    protected function getOpenIDProvider(?array $discovery = null, array $userinfo = []): AbstractProvider
    {
        $discovery ??= ['issuer' => $this->getIssuer(), 'jwks_uri' => 'https://idp.test/keys'];

        $httpClient = self::createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturnCallback(
            function (RequestInterface $request) use ($discovery, $userinfo) {
                $url = (string) $request->getUri();
                $this->requestedUrls[] = $url;

                return $this->createResponse(json_encode(match (true) {
                    str_ends_with($url, '/.well-known/openid-configuration') => $discovery,
                    str_ends_with($url, '/keys') => ['keys' => [self::getJWK()]],
                    str_contains($url, '/userinfo') => $userinfo,
                }));
            }
        );

        return $this->getProvider($httpClient);
    }

    protected function createToken(AbstractProvider $provider, array $claims = [])
    {
        return $provider->createAccessToken([
            'access_token' => '123456789',
            'id_token' => $this->createIdToken($claims),
        ]);
    }

    public static function validClaimsProvider(): array
    {
        return [
            'single audience' => [[]],
            'single audience with another azp' => [['azp' => 'android-client']],
            'single audience as array' => [['aud' => ['applicationId']]],
            'many audiences' => [['aud' => ['another', 'applicationId'], 'azp' => 'applicationId']],
        ];
    }

    #[DataProvider('validClaimsProvider')]
    public function testIdTokenAccepted(array $claims)
    {
        $token = $this->createToken($this->getOpenIDProvider(), $claims);
        parent::assertSame('user-1', $token->getUserId());

        $token = $this->getOpenIDProvider()->parseToken(json_encode([
            'access_token' => '123456789',
            'id_token' => $this->createIdToken($claims),
        ]));
        parent::assertSame('user-1', $token->getUserId());
    }

    public static function invalidClaimsProvider(): array
    {
        return [
            'another aud' => [['aud' => 'another'], 'aud (Audience)'],
            'no aud' => [['aud' => null], 'aud (Audience)'],
            'empty aud' => [['aud' => []], 'aud (Audience)'],
            'another aud as array' => [['aud' => ['another']], 'aud (Audience)'],
            'many aud without azp' => [['aud' => ['applicationId', 'another']], 'azp (Authorized Party)'],
            'many aud with another azp' => [
                ['aud' => ['applicationId', 'another'], 'azp' => 'another'],
                'azp (Authorized Party)'
            ],
            'another iss' => [['iss' => 'https://evil.test'], 'iss (Issuer)'],
            'no iss' => [['iss' => null], 'iss (Issuer)'],
        ];
    }

    #[DataProvider('invalidClaimsProvider')]
    public function testCreateAccessTokenRejectsClaims(array $claims, string $message)
    {
        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage($message);

        $this->createToken($this->getOpenIDProvider(), $claims);
    }

    #[DataProvider('invalidClaimsProvider')]
    public function testParseTokenRejectsClaims(array $claims, string $message)
    {
        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage($message);

        $this->getOpenIDProvider()->parseToken(json_encode([
            'access_token' => '123456789',
            'id_token' => $this->createIdToken($claims),
        ]));
    }

    public function testIdTokenSignedByPublicKeyRejected()
    {
        $this->expectException(InvalidSignatureJWT::class);
        $this->expectExceptionMessage('Not allowed alg inside header');

        $this->getOpenIDProvider()->createAccessToken([
            'access_token' => '123456789',
            'id_token' => $this->createIdToken([], 'HS256'),
        ]);
    }

    /**
     * @param ClientInterface|null $httpClient
     * @param SessionInterface|null $session
     * @return AbstractProvider
     */
    protected function getProvider(?ClientInterface $httpClient = null, ?SessionInterface $session = null)
    {
        $provider = parent::getProvider($httpClient, $session);

        if (!$provider instanceof AbstractProvider) {
            throw new \RuntimeException('Test is trying to get instance of non OpenIDConnect provider');
        }

        return $provider;
    }

    public function testGetAuthorizeUriReturnString()
    {
        parent::assertIsString($this->getProvider()->getAuthorizeUri());
    }

    public function testGetRequestTokenUri()
    {
        parent::assertIsString($this->getProvider()->getRequestTokenUri());
    }

    public function testGetOpenIDUrl()
    {
        parent::assertIsString($this->getProvider()->getOpenIdUrl());
    }

    public function testGetBaseUriReturnString()
    {
        parent::assertIsString($this->getProvider()->getBaseUri());
    }

    public function testGetNameReturnString()
    {
        parent::assertIsString($this->getProvider()->getName());
    }

    /**
     * @return ResponseInterface
     */
    abstract protected function getTestResponseForGetIdentity(): ResponseInterface;

    public function testGetIdentitySuccess()
    {
        $mockedHttpClient = $this->getMockBuilder(ClientInterface::class)
            ->getMock();

        $mockedHttpClient->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->getTestResponseForGetIdentity());

        $this->getProvider($mockedHttpClient)->getIdentity(
            new AccessToken(
                [
                    'access_token' => '123456789'
                ]
            )
        );
    }

    public function testParseTokenEmptyBody()
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage('Provider response with empty body');

        $this->getProvider()->parseToken(
            ''
        );
    }

    public function testParseTokenNotToken()
    {
        $this->expectException(InvalidAccessToken::class);

        $this->getProvider()->parseToken(
            json_encode([])
        );
    }

    public function testParseTokenScalarJson()
    {
        $this->expectException(InvalidAccessToken::class);

        $this->getProvider()->parseToken('123');
    }

    public function testExtractIdentityWithoutJwt()
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage('AccessToken does not contain JWT');

        $this->getProvider()->extractIdentity(
            new \SocialConnect\OpenIDConnect\AccessToken(['access_token' => 'token', 'id_token' => 'test'])
        );
    }
}
