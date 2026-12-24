<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Provider\Session;

/**
 * You are not interested to use native PHP sessions and would like to mock without mocking in PHPUnit
 */
class Dummy implements SessionInterface
{
    protected array $storage = [];

    /**
     * @param string $key
     *
     * @return mixed
     */
    public function get(string $key): mixed
    {
        if (isset($this->storage[$key])) {
            return $this->storage[$key];
        }

        return null;
    }

    /**
     * @param string $key
     * @param mixed $value
     */
    public function set(string $key, mixed $value): void
    {
        $this->storage[$key] = $value;
    }

    /**
     * @param string $key
     */
    public function delete(string $key): void
    {
        if (isset($this->storage[$key])) {
            unset($this->storage[$key]);
        }
    }
}
