<?php

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\OpenIDConnect\Provider\Keycloak;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
use SocialConnect\Provider\Exception\InvalidResponse;
use SocialConnect\Provider\Session\SessionInterface;

class KeycloakTest extends AbstractProviderTestCase
{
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
}
