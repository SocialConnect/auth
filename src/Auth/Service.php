<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Auth;

use SocialConnect\Provider\AbstractBaseProvider;
use SocialConnect\Provider\Exception\InvalidProviderConfiguration;
use SocialConnect\Common\HttpStack;
use SocialConnect\Provider\Session\SessionInterface;

class Service
{
    protected readonly HttpStack $httpStack;

    protected readonly FactoryInterface $factory;

    protected readonly array $config;

    protected readonly SessionInterface $session;

    /**
     * @param HttpStack $httpStack
     * @param SessionInterface $session
     * @param array $config
     * @param FactoryInterface|null $factory
     */
    public function __construct(HttpStack $httpStack, SessionInterface $session, array $config, ?FactoryInterface $factory = null)
    {
        $this->httpStack = $httpStack;
        $this->session = $session;
        $this->config = $config;

        $this->factory = $factory ?? new CollectionFactory();
    }

    /**
     * @param string $name
     * @return array
     * @throws InvalidProviderConfiguration
     */
    public function getProviderConfiguration(string $name): array
    {
        if (isset($this->config['provider'][$name])) {
            return $this->config['provider'][$name];
        }

        throw new InvalidProviderConfiguration(
            'Please setup configuration for ' . ucfirst($name) . ' provider'
        );
    }

    /**
     * Check that provider exists by $name
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool
    {
        return $this->factory->has($name);
    }

    /**
     * Get provider class by $name
     *
     * @param string $name
     * @return \SocialConnect\Provider\AbstractBaseProvider
     * @throws InvalidProviderConfiguration
     */
    public function getProvider(string $name): AbstractBaseProvider
    {
        return $this->factory->factory($name, $this->getProviderConfiguration($name), $this);
    }

    /**
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * @return SessionInterface
     */
    public function getSession(): SessionInterface
    {
        return $this->session;
    }

    /**
     * @return HttpStack
     */
    public function getHttpStack(): HttpStack
    {
        return $this->httpStack;
    }
}
