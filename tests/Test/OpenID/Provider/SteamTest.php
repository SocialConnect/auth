<?php
/**
 * @author Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OpenID\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\OpenID\Exception\Unauthorized;
use SocialConnect\Provider\Exception\InvalidAccessToken;

class SteamTest extends AbstractProviderTestCase
{
    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OpenID\Provider\Steam::class;
    }

    public function testParseUserIdFromIdentity()
    {
        $expectedUserId = 76561198066894048;
        $provider = $this->getProvider();

        $result = parent::callProtectedMethod(
            $provider,
            'parseUserIdFromIdentity',
            [
                'http://steamcommunity.com/openid/id/76561198066894048'
            ]
        );

        parent::assertEquals(
            $expectedUserId,
            $result
        );
    }

    /**
     * {@inheritDoc}
     */
    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'response' => [
                    'players' => [
                        [
                            'steamid' => 1,
                        ]
                    ]
                ]
            ])
        );
    }

    public function testGetAccessTokenByRequestParametersWithNotStringParameter()
    {
        $this->expectException(Unauthorized::class);

        $this->getProvider()->getAccessTokenByRequestParameters(['openid_response_nonce' => ['nonce']]);
    }

    public function testParseUserIdFromIdentityWithoutSteamId()
    {
        $this->expectException(InvalidAccessToken::class);

        parent::callProtectedMethod(
            $this->getProvider(),
            'parseUserIdFromIdentity',
            ['https://steamcommunity.com/openid/id/unknown']
        );
    }
}
