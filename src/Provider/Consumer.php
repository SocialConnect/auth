<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Provider;

class Consumer
{
    protected readonly string $key;

    protected readonly string $secret;

    /**
     * Some API's need another key then secret for API requests
     *
     * @var string|null
     */
    protected ?string $public = null;

    public ?string $callback_url;

    /**
     * @param string $key
     * @param string $secret
     * @param string|null $callback_url
     */
    public function __construct(string $key, string $secret, ?string $callback_url = null)
    {
        $this->key = $key;
        $this->secret = $secret;
        $this->callback_url = $callback_url;
    }

    public function __toString(): string
    {
        return "OAuthConsumer[key=$this->key,secret=$this->secret]";
    }

    /**
     * @return string
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @return string
     */
    public function getSecret(): string
    {
        return $this->secret;
    }

    /**
     * @return string|null
     */
    public function getPublic(): ?string
    {
        return $this->public;
    }

    /**
     * @param string $public
     */
    public function setPublic(string $public): void
    {
        $this->public = $public;
    }
}
