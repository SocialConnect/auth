<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry @ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Common;

use SocialConnect\Provider\Consumer;

abstract class ClientAbstract
{
    protected readonly Consumer $consumer;

    protected ?string $accessToken = null;

    protected readonly HttpStack $httpStack;

    /**
     * @param HttpStack $httpStack
     * @param Consumer $consumer
     * @param string|null $accessToken
     */
    public function __construct(HttpStack $httpStack, Consumer $consumer, ?string $accessToken = null)
    {
        $this->consumer = $consumer;
        $this->httpStack = $httpStack;

        if ($accessToken) {
            $this->setAccessToken($accessToken);
        }
    }

    /**
     * @return string|null
     */
    public function getAccessToken(): ?string
    {
        return $this->accessToken;
    }

    /**
     * @param string $accessToken
     */
    abstract public function setAccessToken(string $accessToken): void;
}
