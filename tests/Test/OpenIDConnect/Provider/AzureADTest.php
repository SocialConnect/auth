<?php

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;
use SocialConnect\JWX\JWT;
use SocialConnect\OAuth2\AccessToken;

class AzureADTest extends AbstractProviderTestCase
{
    protected function getIssuer(): string
    {
        return 'https://login.microsoftonline.com/tenant-1/v2.0';
    }

    public function getProviderConfiguration(): array
    {
        $configuration = parent::getProviderConfiguration();
        $configuration['directoryId'] = 'directoryId';

        return $configuration;
    }

    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OpenIDConnect\Provider\AzureAD::class;
    }

    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'id' => 1,
            ])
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

    private function getMultiTenantProvider()
    {
        return $this->getOpenIDProvider([
            'issuer' => 'https://login.microsoftonline.com/{tenantid}/v2.0',
            'jwks_uri' => 'https://idp.test/keys',
        ]);
    }

    public function testMultiTenantIssuer()
    {
        $token = $this->createToken($this->getMultiTenantProvider(), ['tid' => 'tenant-1']);

        parent::assertSame('user-1', $token->getUserId());
    }

    public function testMultiTenantIssuerWithAnotherTenant()
    {
        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('iss (Issuer)');

        $this->createToken($this->getMultiTenantProvider(), ['tid' => 'tenant-2']);
    }

    public function testMultiTenantIssuerWithoutTenant()
    {
        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('tid (Tenant ID)');

        $this->createToken($this->getMultiTenantProvider());
    }
}
