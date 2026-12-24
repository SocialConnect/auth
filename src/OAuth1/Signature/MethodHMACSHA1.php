<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth1\Signature;

use SocialConnect\Provider\Consumer;
use SocialConnect\OAuth1\Token;
use SocialConnect\OAuth1\Util;

class MethodHMACSHA1 extends AbstractSignatureMethod
{
    /**
     * @return string
     */
    public function getName(): string
    {
        return 'HMAC-SHA1';
    }

    /**
     * {@inheritDoc}
     */
    public function buildSignature(string $signatureBase, Consumer $consumer, Token $token): string
    {
        $parts = [$consumer->getSecret(), $token->getSecret()];

        $parts = Util::urlencodeArrayRFC3986($parts);
        $key = implode('&', $parts);

        return base64_encode(hash_hmac('sha1', $signatureBase, $key, true));
    }
}
