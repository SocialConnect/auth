<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OpenID;

use SocialConnect\Common\Exception\Unsupported;
use SocialConnect\OpenID\Exception\Unauthorized;
use SocialConnect\Provider\AbstractBaseProvider;
use SocialConnect\Provider\Consumer;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Provider\Exception\InvalidResponse;

abstract class AbstractProvider extends AbstractBaseProvider
{
    /**
     * @return string
     */
    abstract public function getOpenIdUrl(): string;

    /**
     * Fields that must be covered by the signature of a positive assertion
     *
     * @link https://openid.net/specs/openid-authentication-2_0.html#positive_assertions
     */
    private const array REQUIRED_SIGNED_FIELDS = [
        'op_endpoint',
        'claimed_id',
        'identity',
        'return_to',
        'response_nonce',
        'assoc_handle',
    ];

    private const string SESSION_STATE_KEY = 'openid_state';

    protected int $version;

    protected string $loginEntrypoint;

    /**
     * @param string $state
     * @return string
     */
    private function makeReturnToUrl(string $state): string
    {
        $url = $this->getRedirectUrl();

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query(['state' => $state], '', '&');
    }

    /**
     * @param bool $immediate
     * @return string
     * @throws \Exception
     */
    protected function makeAuthUrlV2(bool $immediate): string
    {
        $returnTo = $this->getRedirectUrl();

        if (!$this->getBoolOption('stateless', false)) {
            $state = $this->generateState();
            $this->session->set(self::SESSION_STATE_KEY, $state);

            $returnTo = $this->makeReturnToUrl($state);
        }

        $params = [
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => $immediate ? 'checkid_immediate' : 'checkid_setup',
            'openid.return_to' => $returnTo,
            'openid.realm' => $this->getRedirectUrl()
        ];

        $params['openid.ns.sreg'] = 'http://openid.net/extensions/sreg/1.1';
        $params['openid.identity'] = $params['openid.claimed_id'] = 'http://specs.openid.net/auth/2.0/identifier_select';

        return $this->loginEntrypoint . '?' . http_build_query($params, '', '&');
    }

    /**
     * @param string $url
     * @return string
     * @throws InvalidResponse
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    protected function discover(string $url): string
    {
        $response = $this->executeRequest(
            $this->httpStack->createRequest('GET', $url)
        );

        $contentType = $response->getHeaderLine('Content-Type');
        if (strpos($contentType, 'application/xrds+xml;charset=utf-8') === false) {
            throw new InvalidResponse(
                'Unexpected Content-Type',
                $response
            );
        }

        $xml = new \SimpleXMLElement($response->getBody()->getContents());

        $this->version = 2;
        $this->loginEntrypoint = (string)$xml->XRD->Service->URI;

        return $this->getOpenIdUrl();
    }

    /**
     * {@inheritdoc}
     */
    public function makeAuthUrl(): string
    {
        $this->discover($this->getOpenIdUrl());

        return $this->makeAuthUrlV2(false);
    }

    /**
     * @param string $identity
     * @return string
     * @throws InvalidAccessToken
     */
    abstract protected function parseUserIdFromIdentity(string $identity): string;

    protected function getRequiredRequestParameter(array $requestParameters, string $key): string
    {
        if (is_string($requestParameters[$key] ?? null)) {
            return $requestParameters[$key];
        }

        throw new Unauthorized("There is no required parameter called: '{$key}'");
    }

    /**
     * @param string $nonce
     * @return int
     * @throws Unauthorized
     */
    protected function splitNonce(string $nonce): int
    {
        $result = preg_match('/(\d{4})-(\d\d)-(\d\d)T(\d\d):(\d\d):(\d\d)Z(.*)/', $nonce, $matches);
        if ($result !== 1) {
            throw new Unauthorized('Unexpected nonce format');
        }

        list(,$year, $month, $day, $hour, $min, $sec) = $matches;

        try {
            $timestamp = new \DateTime('now', new \DateTimeZone('UTC'));
            $timestamp->setDate((int) $year, (int) $month, (int) $day);
            $timestamp->setTime((int) $hour, (int) $min, (int) $sec);
        } catch (\Throwable $e) {
            throw new Unauthorized('Timestamp from nonce is not valid', $e->getCode(), $e);
        }

        return $timestamp->getTimestamp();
    }

    /**
     * @param string $nonce
     * @return void
     * @throws Unauthorized
     */
    protected function checkNonce(string $nonce): void
    {
        $stamp = $this->splitNonce($nonce);

        $skew = 60;
        $now = time();

        if ($stamp <= $now - $skew) {
            throw new Unauthorized("Timestamp from nonce is earlier then time() - {$skew}s");
        }

        if ($stamp >= $now + $skew) {
            throw new Unauthorized("Timestamp from nonce is older then time() + {$skew}s");
        }
    }

    /**
     * @param string $signed Comma-separated list of signed fields
     * @return void
     * @throws Unauthorized
     */
    private function checkSignedFields(string $signed): void
    {
        $missing = array_diff(self::REQUIRED_SIGNED_FIELDS, explode(',', $signed));
        if ($missing) {
            throw new Unauthorized('Required fields are not signed: ' . implode(', ', $missing));
        }
    }

    /**
     * Check that the assertion was issued for the login started in this session and forget its state,
     * so the same callback cannot be used twice or opened in another browser
     *
     * @param array $requestParameters
     * @return string Value of return_to that must be covered by the signature
     * @throws Unauthorized
     */
    private function consumeReturnTo(array $requestParameters): string
    {
        if ($this->getBoolOption('stateless', false)) {
            return $this->getRedirectUrl();
        }

        $state = $this->session->get(self::SESSION_STATE_KEY);
        if (!is_string($state) || $state === '') {
            throw new Unauthorized('There is no started OpenID authorization inside Session');
        }

        $expected = $this->makeReturnToUrl($state);
        if (!hash_equals($expected, $this->getRequiredRequestParameter($requestParameters, 'openid_return_to'))) {
            // Keep the state, otherwise a forged callback is able to break the login of the visitor
            throw new Unauthorized('Unexpected openid_return_to, possible CSRF attack');
        }

        $this->session->delete(self::SESSION_STATE_KEY);

        return $expected;
    }

    /**
     * @link http://openid.net/specs/openid-authentication-2_0.html#verification
     *
     * @param array $requestParameters
     * @return AccessToken
     * @throws InvalidAccessToken
     * @throws InvalidResponse
     * @throws Unauthorized
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function getAccessTokenByRequestParameters(array $requestParameters): AccessToken
    {
        $nonce = $this->getRequiredRequestParameter($requestParameters, 'openid_response_nonce');
        $this->checkNonce($nonce);

        $signed = $this->getRequiredRequestParameter($requestParameters, 'openid_signed');
        $this->checkSignedFields($signed);

        $opEndpoint = $this->getRequiredRequestParameter($requestParameters, 'openid_op_endpoint');
        $identity = $this->getRequiredRequestParameter($requestParameters, 'openid_identity');

        $returnTo = $this->consumeReturnTo($requestParameters);

        $params = [
            'openid.assoc_handle' => $this->getRequiredRequestParameter($requestParameters, 'openid_assoc_handle'),
            'openid.signed' => $signed,
            'openid.sig' => $this->getRequiredRequestParameter($requestParameters, 'openid_sig'),
            'openid.ns' => $this->getRequiredRequestParameter($requestParameters, 'openid_ns'),
            'openid.op_endpoint' => $opEndpoint,
            'openid.claimed_id' => $this->getRequiredRequestParameter($requestParameters, 'openid_claimed_id'),
            'openid.identity' => $identity,
            'openid.return_to' => $returnTo,
            'openid.response_nonce' => $nonce,
            'openid.mode' => 'check_authentication'
        ];

        // Request parameters are controlled by the visitor, never use them to find the server that verifies the assertion
        $this->discover($this->getOpenIdUrl());

        if ($opEndpoint !== $this->loginEntrypoint) {
            throw new Unauthorized('Unexpected openid_op_endpoint');
        }

        $response = $this->executeRequest(
            $this->httpStack->createRequest('POST', $this->loginEntrypoint)
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withBody($this->httpStack->createStream(http_build_query($params, '', '&')))
        );

        $content = $response->getBody()->getContents();
        // Response is a list of "key:value" lines, match the whole line to ignore this text inside other fields
        if (preg_match('/^is_valid:true$/m', $content)) {
            return new AccessToken(
                $identity,
                $this->parseUserIdFromIdentity($identity)
            );
        }

        throw new InvalidAccessToken;
    }

    /**
     * {@inheritDoc}
     */
    protected function createConsumer(array $parameters): Consumer
    {
        return new Consumer(
            $this->getRequiredStringParameter('applicationId', $parameters),
            ''
        );
    }

    /**
     * {@inheritDoc}
     */
    public function createAccessToken(array $information): AccessToken
    {
        throw new Unsupported('It\'s useful to use this method for OpenID, are you sure?');
    }
}
