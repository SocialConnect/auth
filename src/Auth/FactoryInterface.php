<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Auth;

use SocialConnect\Provider\AbstractBaseProvider;

interface FactoryInterface
{
    /**
     * @param string $id
     * @param array $parameters
     * @param Service $service
     * @return AbstractBaseProvider
     */
    public function factory(string $id, array $parameters, Service $service): AbstractBaseProvider;

    /**
     * @param string $id
     * @return boolean
     */
    public function has(string $id): bool;
}
