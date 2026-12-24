<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Provider;

interface AccessTokenInterface
{
    /**
     * @return string|null
     */
    public function getToken(): ?string;

    /**
     * @return string|null
     */
    public function getUserId(): ?string;

    /**
     * @return integer|null
     */
    public function getExpires(): ?int;

    /**
     * @return string|null
     */
    public function getEmail(): ?string;
}
