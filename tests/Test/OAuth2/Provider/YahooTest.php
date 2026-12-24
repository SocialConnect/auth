<?php
/**
 * SocialConnect project
 *
 * @author: Bogdan Popa https://github.com/icex <bogdan@pixelwattstudio.com>
 */


namespace Test\OAuth2\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\Common\Entity\User;
use SocialConnect\OAuth2\AccessToken;

class YahooTest extends AbstractProviderTestCase
{
    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OAuth2\Provider\Yahoo::class;
    }

    /**
     * @throws \SocialConnect\Provider\Exception\InvalidAccessToken
     */
    public function testParseTokenSuccess()
    {
        $expectedToken = 'XXXXXXXX';
        $expectedUserId = 'ETAPBOZJBRRBKZE6LLUMJYD3JA';

        $accessToken = $this->getProvider()->parseToken(
            json_encode(
                [
                    'access_token' => $expectedToken,
                    // Yahoo uses xoauth_yahoo_guid instead of user_id
                    'xoauth_yahoo_guid' => $expectedUserId
                ]
            )
        );

        parent::assertInstanceOf(AccessToken::class, $accessToken);
        parent::assertSame($expectedToken, $accessToken->getToken());
        parent::assertSame($expectedUserId, $accessToken->getUserId());
    }

    public static function genderProvider(): array
    {
        return [
            ['M', User::GENDER_MALE],
            ['F', User::GENDER_FEMALE],
            ['female', User::GENDER_FEMALE],
            ['', null],
        ];
    }

    #[DataProvider('genderProvider')]
    public function testGetIdentityGender(string $value, ?string $expected): void
    {
        $httpClient = $this->mockClientResponse(
            json_encode(['profile' => ['guid' => '12345', 'gender' => $value]])
        );

        $result = $this->getProvider($httpClient)->getIdentity(
            new AccessToken(['access_token' => '123456789', 'xoauth_yahoo_guid' => '12345'])
        );

        parent::assertInstanceOf(User::class, $result);
        parent::assertSame($expected, $result->getGender());
    }

    public function testGetIdentityWithImageAndIms(): void
    {
        $httpClient = $this->mockClientResponse(
            json_encode([
                'profile' => [
                    'guid' => '12345',
                    'image' => ['imageUrl' => 'https://example.com/avatar.png'],
                    'ims' => [['handle' => 'johndoe', 'type' => 'YAHOO']],
                ],
            ])
        );

        $result = $this->getProvider($httpClient)->getIdentity(
            new AccessToken(['access_token' => '123456789', 'xoauth_yahoo_guid' => '12345'])
        );

        parent::assertInstanceOf(User::class, $result);
        parent::assertSame('https://example.com/avatar.png', $result->pictureURL);
        parent::assertSame('johndoe', $result->username);
    }

    /**
     * {@inheritDoc}
     */
    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'profile' => [
                    'id' => 12345,
                ]
            ])
        );
    }
}
