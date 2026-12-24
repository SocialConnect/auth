<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\OAuth1;

use PHPUnit\Framework\Attributes\DataProvider;
use SocialConnect\OAuth1\AccessToken;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use Test\AbstractTestCase;

class AccessTokenTest extends AbstractTestCase
{
    public function testConstructMethod()
    {
        $token = new AccessToken([
            'oauth_token' => 'key',
            'oauth_token_secret' => 'secret'
        ]);
        $this->assertEquals('key', $token->getKey());
        $this->assertEquals('secret', $token->getSecret());

        return $token;
    }

    public function testGetUserId()
    {
        $token = $this->testConstructMethod();
        $this->assertNull($token->getUserId());

        $userId = '12345';
        $token->setUserId($userId);

        $this->assertSame($userId, $token->getUserId());
    }

    public function testExceptionTokenIsNotString()
    {
        $this->expectException(InvalidAccessToken::class);

        new AccessToken([
            'oauth_token' => ['key'],
            'oauth_token_secret' => 'secret'
        ]);
    }

    #[DataProvider('optionalFieldsProvider')]
    public function testExceptionOptionalFieldIsNotScalar(string $field)
    {
        $this->expectException(InvalidAccessToken::class);
        $this->expectExceptionMessage("{$field} value must be a scalar");

        new AccessToken(['oauth_token' => 'key', 'oauth_token_secret' => 'secret', $field => ['value']]);
    }

    public static function optionalFieldsProvider(): array
    {
        return [['user_id'], ['screen_name']];
    }
}
