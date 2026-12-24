<?php
/**
 * @author Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OpenID\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SocialConnect\OpenID\Exception\Unauthorized;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Provider\Session\Dummy;
use SocialConnect\Provider\Session\SessionInterface;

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

    #[DataProvider('getInvalidIdentities')]
    public function testParseUserIdFromIdentityRejectsUnexpectedFormat(string $identity)
    {
        $this->expectException(InvalidAccessToken::class);

        parent::callProtectedMethod($this->getProvider(), 'parseUserIdFromIdentity', [$identity]);
    }

    public static function getInvalidIdentities(): array
    {
        return [
            'another host' => ['https://attacker.example/openid/id/76561198066894048'],
            'host suffix' => ['https://steamcommunity.com.attacker.example/openid/id/76561198066894048'],
            'trailing data' => ['https://steamcommunity.com/openid/id/76561198066894048/1'],
            'trailing new line' => ["https://steamcommunity.com/openid/id/76561198066894048\n"],
            'without id' => ['https://steamcommunity.com/openid/id/'],
        ];
    }

    /**
     * The attacker's server confirms any assertion, so the provider must never ask it
     */
    #[DataProvider('getForgedParameters')]
    public function testForgedCallbackIsRejected(array $parameters, string $expectedMessage)
    {
        $requestedUrls = [];

        try {
            $this->getProvider($this->createHttpClient($requestedUrls), $this->createSession())
                ->getAccessTokenByRequestParameters($parameters + $this->getCallbackParameters());

            parent::fail('Forged callback was accepted');
        } catch (Unauthorized $e) {
            parent::assertStringContainsString($expectedMessage, $e->getMessage());
        }

        foreach ($requestedUrls as $url) {
            parent::assertStringStartsWith('https://steamcommunity.com/', $url);
        }
    }

    public static function getForgedParameters(): array
    {
        return [
            'claimed_id and op_endpoint of the attacker' => [
                [
                    'openid_claimed_id' => 'https://attacker.example/id',
                    'openid_op_endpoint' => 'https://attacker.example/login',
                ],
                'Unexpected openid_op_endpoint',
            ],
            'op_endpoint of the attacker' => [
                ['openid_op_endpoint' => 'https://attacker.example/login'],
                'Unexpected openid_op_endpoint',
            ],
            'identity is not signed' => [
                ['openid_signed' => 'signed,op_endpoint,claimed_id,return_to,response_nonce,assoc_handle'],
                'Required fields are not signed: identity',
            ],
            'identity is not a string' => [
                ['openid_identity' => ['https://steamcommunity.com/openid/id/76561198066894048']],
                'openid_identity',
            ],
        ];
    }

    public function testClaimedIdIsNotUsedForDiscovery()
    {
        $requestedUrls = [];

        try {
            $this->getProvider($this->createHttpClient($requestedUrls), $this->createSession())->getAccessTokenByRequestParameters(
                ['openid_claimed_id' => 'https://attacker.example/id'] + $this->getCallbackParameters()
            );

            parent::fail('Forged callback was accepted');
        } catch (InvalidAccessToken $e) {
            parent::assertSame(
                ['https://steamcommunity.com/openid/id', 'https://steamcommunity.com/openid/login'],
                $requestedUrls
            );
        }
    }

    #[DataProvider('getNegativeVerificationResponses')]
    public function testNegativeVerificationResponseIsRejected(string $verificationResponse)
    {
        $requestedUrls = [];

        $this->expectException(InvalidAccessToken::class);

        $this->getProvider($this->createHttpClient($requestedUrls, $verificationResponse), $this->createSession())
            ->getAccessTokenByRequestParameters($this->getCallbackParameters());
    }

    public static function getNegativeVerificationResponses(): array
    {
        return [
            'true inside another field' => ["is_valid:false\ninvalidate_handle:is_valid:true\n"],
            'key with a prefix' => ["is_valid:false\nnot_is_valid:true\n"],
            'value with a suffix' => ["is_valid:trueish\n"],
            'value on the next line' => ["is_valid:\ntrue\n"],
            'empty response' => [''],
        ];
    }

    public function testCallbackCannotBeReplayed()
    {
        $requestedUrls = [];
        $provider = $this->getProvider(
            $this->createHttpClient($requestedUrls, "is_valid:true\n"),
            $this->createSession()
        );
        $parameters = $this->getCallbackParameters();

        parent::assertSame('76561198066894048', $provider->getAccessTokenByRequestParameters($parameters)->getUserId());
        $requestedUrls = [];

        try {
            $provider->getAccessTokenByRequestParameters($parameters);

            parent::fail('Callback was accepted twice');
        } catch (Unauthorized $e) {
            parent::assertStringContainsString('no started OpenID authorization', $e->getMessage());
            parent::assertSame([], $requestedUrls);
        }
    }

    #[DataProvider('getForeignReturnTo')]
    public function testCallbackOfAnotherSessionIsRejected(array $parameters)
    {
        $requestedUrls = [];
        $session = $this->createSession();
        $provider = $this->getProvider($this->createHttpClient($requestedUrls, "is_valid:true\n"), $session);

        try {
            $provider->getAccessTokenByRequestParameters($parameters + $this->getCallbackParameters());

            parent::fail('Callback of another session was accepted');
        } catch (Unauthorized $e) {
            parent::assertStringContainsString('openid_return_to', $e->getMessage());
        }

        parent::assertSame([], $requestedUrls);
        parent::assertSame('test-state', $session->get('openid_state'), 'Forged callback must not break the login');
    }

    public static function getForeignReturnTo(): array
    {
        return [
            'another state' => [['openid_return_to' => 'http://localhost:8000/steam/?state=attacker']],
            'state only outside of return_to' => [
                ['openid_return_to' => 'http://localhost:8000/steam/', 'state' => 'test-state'],
            ],
            'not a string' => [['openid_return_to' => ['http://localhost:8000/steam/?state=test-state']]],
        ];
    }

    /**
     * @param string $redirectUri
     * @param array $options
     * @param string $expectedReturnTo Regular expression
     */
    #[DataProvider('getReturnToConfigurations')]
    public function testReturnToIsTheSameInAuthUrlAndVerification(
        string $redirectUri,
        array $options,
        string $expectedReturnTo
    ) {
        $verified = [];
        $requestedUrls = [];
        $steam = $this->createHttpClient($requestedUrls, "is_valid:true\n");
        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturnCallback(
            function (RequestInterface $request) use ($steam, &$verified) {
                if ($request->getMethod() === 'POST') {
                    parse_str((string) $request->getBody(), $verified);
                }

                return $steam->sendRequest($request);
            }
        );

        $provider = new \SocialConnect\OpenID\Provider\Steam(
            $this->getHttpStackMock($httpClient),
            new Dummy(),
            ['applicationId' => 'applicationId', 'redirectUri' => $redirectUri, 'options' => $options]
        );

        parse_str((string) parse_url($provider->makeAuthUrl(), PHP_URL_QUERY), $authParameters);
        $returnTo = $authParameters['openid_return_to'];

        parent::assertMatchesRegularExpression($expectedReturnTo, $returnTo);

        $provider->getAccessTokenByRequestParameters(
            ['openid_return_to' => $returnTo] + $this->getCallbackParameters()
        );

        parent::assertSame($returnTo, $verified['openid_return_to']);
    }

    public static function getReturnToConfigurations(): array
    {
        return [
            'without query' => ['http://localhost/cb/', [], '~^http://localhost/cb/\?state=[0-9a-f]{32}$~D'],
            'with query' => ['http://localhost/cb?a=b', [], '~^http://localhost/cb\?a=b&state=[0-9a-f]{32}$~D'],
            'stateless' => ['http://localhost/cb/', ['stateless' => true], '~^http://localhost/cb/$~D'],
        ];
    }

    private function createSession(): SessionInterface
    {
        $session = new Dummy();
        $session->set('openid_state', 'test-state');

        return $session;
    }

    private function getCallbackParameters(): array
    {
        return [
            'openid_ns' => 'http://specs.openid.net/auth/2.0',
            'openid_op_endpoint' => 'https://steamcommunity.com/openid/login',
            'openid_assoc_handle' => '1234567890',
            'openid_signed' => 'signed,op_endpoint,claimed_id,identity,return_to,response_nonce,assoc_handle',
            'openid_claimed_id' => 'https://steamcommunity.com/openid/id/76561198066894048',
            'openid_identity' => 'https://steamcommunity.com/openid/id/76561198066894048',
            'openid_return_to' => 'http://localhost:8000/steam/?state=test-state',
            'openid_response_nonce' => gmdate('Y-m-d\TH:i:s\Z') . 'test',
            'openid_sig' => 'forged',
        ];
    }

    /**
     * Steam rejects the signature, any other server accepts it
     */
    private function createHttpClient(
        array &$requestedUrls,
        string $steamResponse = "ns:http://specs.openid.net/auth/2.0\nis_valid:false\n"
    ): ClientInterface {
        $httpClient = $this->createStub(ClientInterface::class);

        $httpClient->method('sendRequest')->willReturnCallback(
            function (RequestInterface $request) use (&$requestedUrls, $steamResponse) {
                $requestedUrls[] = (string) $request->getUri();
                $host = $request->getUri()->getHost();

                if ($request->getMethod() === 'POST') {
                    return $this->createResponse(
                        $host === 'steamcommunity.com'
                            ? $steamResponse
                            : "ns:http://specs.openid.net/auth/2.0\nis_valid:true\n"
                    );
                }

                $endpoint = $host === 'steamcommunity.com'
                    ? 'https://steamcommunity.com/openid/login'
                    : 'https://attacker.example/login';

                return $this->createResponse(
                    "<XRDS><XRD><Service><URI>{$endpoint}</URI></Service></XRD></XRDS>",
                    200,
                    ['Content-Type' => 'application/xrds+xml;charset=utf-8']
                );
            }
        );

        return $httpClient;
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
