<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OAuth2\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\Common\Entity\User;
use SocialConnect\Common\Exception\Unsupported;
use SocialConnect\OAuth2\AccessToken;

class VimeoTest extends AbstractProviderTestCase
{
    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OAuth2\Provider\Vimeo::class;
    }

    public function testGetIdentityInternalServerError()
    {
        // to skip warning
        parent::assertTrue(true);
    }
    
    public function testGetIdentityNotValidJSON()
    {
        // to skip warning
        parent::assertTrue(true);
    }

    public function testGetIdentitySuccess()
    {
        parent::markTestSkipped('Special for Vimeo');
    }

    public function testParseTokenWithUser(): void
    {
        $provider = $this->getProvider();

        $accessToken = $provider->parseToken(
            json_encode([
                'access_token' => 'XXXXXXXX',
                'user' => [
                    'uri' => '/users/12345',
                    'name' => 'John Doe',
                ],
            ])
        );

        parent::assertSame('12345', $accessToken->getUserId());

        $user = $provider->getIdentity($accessToken);

        parent::assertInstanceOf(User::class, $user);
        parent::assertSame('12345', $user->id);
        parent::assertSame('John Doe', $user->fullname);
    }

    /**
     * {@inheritDoc}
     */
    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'id' => 12345,
            ])
        );
    }

    public function testGetIdentityWithoutUserFromTokenResponse()
    {
        $this->expectException(Unsupported::class);

        $this->getProvider()->getIdentity(new AccessToken(['access_token' => '123456789']));
    }
}
