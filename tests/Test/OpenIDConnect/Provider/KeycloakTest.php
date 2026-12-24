<?php

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\OpenIDConnect\Exception\InvalidJWT;
use SocialConnect\OpenIDConnect\Provider\Keycloak;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
use SocialConnect\Provider\Exception\InvalidResponse;
use SocialConnect\Provider\Session\SessionInterface;

class KeycloakTest extends AbstractProviderTestCase
{
    protected function getIssuer(): string
    {
        return 'https://keycloak_server/auth/realms/your_master';
    }

    /**
     * {@inheritdoc}
     */
    protected function getProviderClassName()
    {
        return \SocialConnect\OpenIDConnect\Provider\Keycloak::class;
    }

    public function getProviderConfiguration(): array
    {
        return parent::getProviderConfiguration() + [
            'baseUrl' => 'https://keycloak_server/auth',
            'realm' => 'your_master',
        ];
    }

    protected function getTestResponseForGetIdentity(): ResponseInterface
    {
        return $this->createResponse(
            json_encode([
                'sub' => 'uuid4',
            ])
        );
    }

    public function testMissingRequiredParameterReportsProviderName()
    {
        $this->expectException(InvalidProviderConfiguration::class);
        $this->expectExceptionMessage("for 'keycloak' provider configuration");

        new Keycloak($this->getHttpStackMock(), self::createStub(SessionInterface::class), []);
    }

    public function testGetIdentityWithInvalidBirthdate()
    {
        $user = $this->getProvider($this->mockClientResponse(json_encode(['sub' => 'uuid4', 'birthdate' => 'invalid'])))
            ->getIdentity(new AccessToken(['access_token' => 'token']));

        parent::assertSame('uuid4', $user->id);
        parent::assertNull($user->getBirthday());
    }

    public function testGetIdentityScalarJson()
    {
        $this->expectException(InvalidResponse::class);

        $this->getProvider($this->mockClientResponse('123'))
            ->getIdentity(new AccessToken(['access_token' => 'token']));
    }

    public function testGetIdentityWithSameSubject()
    {
        $provider = $this->getOpenIDProvider(null, ['sub' => 'user-1']);

        parent::assertSame('user-1', $provider->getIdentity($this->createToken($provider))->id);
    }

    public function testGetIdentityWithAnotherSubject()
    {
        $provider = $this->getOpenIDProvider(null, ['sub' => 'victim']);
        $token = $this->createToken($provider);

        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('sub (Subject)');

        $provider->getIdentity($token);
    }

    public function testGetIdentityWithoutSubject()
    {
        $provider = $this->getOpenIDProvider(null, ['name' => 'victim']);
        $token = $this->createToken($provider, ['sub' => null]);

        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('sub (Subject)');

        $provider->getIdentity($token);
    }

    public function testDiscoveryRequestedOnce()
    {
        $this->createToken($this->getOpenIDProvider());

        parent::assertSame(
            [
                'https://keycloak_server/auth/realms/your_master/.well-known/openid-configuration',
                'https://idp.test/keys',
            ],
            $this->requestedUrls
        );
    }

    public function testDiscoveryWithoutIssuer()
    {
        $this->expectException(InvalidJWT::class);
        $this->expectExceptionMessage('Unknown issuer');

        $this->createToken($this->getOpenIDProvider(['jwks_uri' => 'https://idp.test/keys']));
    }
}
