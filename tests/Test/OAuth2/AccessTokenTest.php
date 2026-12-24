<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OAuth2;

use PHPUnit\Framework\Attributes\DataProvider;
use SocialConnect\OAuth2\AccessToken;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use Test\AbstractTestCase;

class AccessTokenTest extends AbstractTestCase
{
    public function testConstructSuccess()
    {
        $expectedToken = "XSFJSKLFJDLKFJDLSJFLDSJFDSLFSD";
        $expectedExpires = time();
        $expectedUserId = 123456789;

        $token = new AccessToken(
            [
                'access_token' => $expectedToken,
                'expires' => $expectedExpires,
                'user_id' => $expectedUserId
            ]
        );

        $this->assertSame($expectedToken, $token->getToken());
        $this->assertSame((string) $expectedUserId, $token->getUserId());
        $this->assertSame($expectedExpires, $token->getExpires());

        return $token;
    }

    public function testConstructSuccessWithExpiresIn()
    {
        $expectedToken = "XSFJSKLFJDLKFJDLSJFLDSJFDSLFSD";
        $expectedExpires = time();
        $expectedUserId = 123456789;

        $token = new AccessToken(
            [
                'access_token' => $expectedToken,
                'expires_in' => $expectedExpires,
                'user_id' => $expectedUserId
            ]
        );

        $this->assertSame($expectedToken, $token->getToken());
        $this->assertSame((string) $expectedUserId, $token->getUserId());
        $this->assertTrue($expectedExpires < $token->getExpires());

        return $token;
    }

    public function testSetUserId()
    {
        $expectedToken = "XSFJSKLFJDLKFJDLSJFLDSJFDSLFSD";

        $token = new AccessToken(
            [
                'access_token' => $expectedToken,
            ]
        );

        $this->assertSame($expectedToken, $token->getToken());
        $this->assertNull($token->getUserId());
        $this->assertNull($token->getExpires());

        $expectedUserId = '123456';

        $token->setUserId($expectedUserId);
        $this->assertSame($expectedUserId, $token->getUserId());

        return $token;
    }

    public function testExceptionNotString()
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage('API returned data without access_token field');

        new AccessToken([]);
    }

    public function testConstructWithNumericStringExpires()
    {
        $timestamp = time();

        $token = new AccessToken(['access_token' => 'token', 'expires' => (string) $timestamp]);
        $this->assertSame($timestamp, $token->getExpires());

        $token = new AccessToken(['access_token' => 'token', 'expires_in' => '3600']);
        $this->assertGreaterThanOrEqual($timestamp + 3600, $token->getExpires());
    }

    public function testExceptionAccessTokenIsNotString()
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage('access_token value must be a string');

        new AccessToken(['access_token' => ['token']]);
    }

    public function testExceptionExpiresIsNotNumeric()
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage('expires value must be an integer');

        new AccessToken(['access_token' => 'token', 'expires' => '2027-01-01T00:00:00Z']);
    }

    #[DataProvider('optionalFieldsProvider')]
    public function testExceptionOptionalFieldIsNotScalar(string $field)
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage("{$field} value must be a scalar");

        new AccessToken(['access_token' => 'token', $field => ['value']]);
    }

    public static function optionalFieldsProvider(): array
    {
        return [['user_id'], ['refresh_token'], ['email']];
    }
}
