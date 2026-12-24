<?php
/**
 * @author Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;

class GoogleTest extends AbstractProviderTestCase
{
    protected function getIssuer(): string
    {
        return 'https://accounts.google.com';
    }

    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OpenIDConnect\Provider\Google::class;
    }

    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'id' => 1,
            ])
        );
    }

    public function testGetIdentityWithSameSubject()
    {
        $provider = $this->getOpenIDProvider(null, ['id' => 'user-1']);

        parent::assertSame('user-1', $provider->getIdentity($this->createToken($provider))->id);
    }

    public function testGetIdentityWithAnotherSubject()
    {
        $provider = $this->getOpenIDProvider(null, ['id' => 'victim']);
        $token = $this->createToken($provider);

        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('sub (Subject)');

        $provider->getIdentity($token);
    }

    public function testIssuerWithoutScheme()
    {
        $token = $this->createToken($this->getOpenIDProvider(), ['iss' => 'accounts.google.com']);

        parent::assertSame('user-1', $token->getUserId());
    }
}
