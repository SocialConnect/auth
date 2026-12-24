<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace Test\OAuth1;

use SocialConnect\OAuth1\Util;
use Test\AbstractTestCase;

class UtilTest extends AbstractTestCase
{
    public function testUrlencodeRFC3986()
    {
        parent::assertSame('a%20b~%2B', Util::urlencodeRFC3986('a b~+'));
        parent::assertSame('123', Util::urlencodeRFC3986(123));
    }

    public function testUrlencodeArrayRFC3986()
    {
        parent::assertSame(
            ['a b' => 'c%20d', 'nested' => ['%26', '1']],
            Util::urlencodeArrayRFC3986(['a b' => 'c d', 'nested' => ['&', 1]])
        );
    }

    public function testBuildHttpQuerySortsParameters()
    {
        parent::assertSame(
            'a=1&b%20c=x&b%20c=y%20z',
            Util::buildHttpQuery(['b c' => ['y z', 'x'], 'a' => 1])
        );
        parent::assertSame('', Util::buildHttpQuery([]));
    }
}
