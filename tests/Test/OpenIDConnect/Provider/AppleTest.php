<?php
/**
 * @author Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OpenIDConnect\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\JWX\JWT;
use SocialConnect\OAuth2\AccessToken;

class AppleTest extends AbstractProviderTestCase
{
    protected function getIssuer(): string
    {
        return 'https://appleid.apple.com';
    }

    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OpenIDConnect\Provider\Apple::class;
    }

    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'id' => 1,
            ])
        );
    }

    public function testGetOpenIDUrl()
    {
        $this->markTestSkipped(
            'Nothing to test, '
            . 'because Apple->testGetOpenIDUrl will throw an exception on call'
        );
    }

    public function testGetIdentitySuccess()
    {
        $mockedHttpClient = self::createStub(ClientInterface::class);

        $accessToken = $this->getMockBuilder(\SocialConnect\OpenIDConnect\AccessToken::class)
            ->disableOriginalConstructor()
            ->getMock();

        $jwtToken = self::createStub(JWT::class);

        $accessToken->expects($this->once())
            ->method('getJwt')
            ->willReturn($jwtToken);

        $this->getProvider($mockedHttpClient)->getIdentity($accessToken);
    }

    #[DataProvider('emailVerifiedProvider')]
    public function testExtractIdentityEmailVerified(bool|string $value, bool $expected)
    {
        $jwtToken = self::createStub(JWT::class);
        $jwtToken->method('getPayload')->willReturn(['sub' => 'id', 'email_verified' => $value]);

        $accessToken = self::createStub(\SocialConnect\OpenIDConnect\AccessToken::class);
        $accessToken->method('getJwt')->willReturn($jwtToken);

        parent::assertSame($expected, $this->getProvider()->extractIdentity($accessToken)->emailVerified);
    }

    public static function emailVerifiedProvider(): array
    {
        return [
            [true, true],
            [false, false],
            ['true', true],
            ['false', false],
        ];
    }
}
