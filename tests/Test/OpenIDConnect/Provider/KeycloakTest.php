<?php

namespace Test\OpenIDConnect\Provider;

use Psr\Http\Message\ResponseInterface;
use SocialConnect\OpenIDConnect\Provider\Keycloak;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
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
}
