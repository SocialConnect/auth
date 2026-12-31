<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Auth;

use LogicException;
use SocialConnect\OAuth1;
use SocialConnect\OAuth2;
use SocialConnect\OpenID;
use SocialConnect\OpenIDConnect;
use SocialConnect\Provider\AbstractBaseProvider;

class CollectionFactory implements FactoryInterface
{
    protected array $providers = [
        // OAuth1
        OAuth2\Provider\Twitter::NAME       => OAuth2\Provider\Twitter::class,
        OAuth1\Provider\Tumblr::NAME        => OAuth1\Provider\Tumblr::class,
        OAuth1\Provider\Atlassian::NAME     => OAuth1\Provider\Atlassian::class,
        OAuth1\Provider\Trello::NAME        => OAuth1\Provider\Trello::class,
        // OAuth2
        OAuth2\Provider\Facebook::NAME      => OAuth2\Provider\Facebook::class,
        //OAuth2\Provider\Google::NAME        => OAuth2\Provider\Google::class,
        OAuth2\Provider\GitHub::NAME        => OAuth2\Provider\GitHub::class,
        OAuth2\Provider\Instagram::NAME     => OAuth2\Provider\Instagram::class,
        OAuth2\Provider\Vk::NAME            => OAuth2\Provider\Vk::class,
        OAuth2\Provider\Slack::NAME         => OAuth2\Provider\Slack::class,
        OAuth2\Provider\Twitch::NAME        => OAuth2\Provider\Twitch::class,
        OAuth2\Provider\Bitbucket::NAME     => OAuth2\Provider\Bitbucket::class,
        OAuth2\Provider\Amazon::NAME        => OAuth2\Provider\Amazon::class,
        OAuth2\Provider\GitLab::NAME        => OAuth2\Provider\GitLab::class,
        OAuth2\Provider\Vimeo::NAME         => OAuth2\Provider\Vimeo::class,
        OAuth2\Provider\DigitalOcean::NAME  => OAuth2\Provider\DigitalOcean::class,
        OAuth2\Provider\Yandex::NAME        => OAuth2\Provider\Yandex::class,
        OAuth2\Provider\MailRu::NAME        => OAuth2\Provider\MailRu::class,
        OAuth2\Provider\Microsoft::NAME     => OAuth2\Provider\Microsoft::class,
        OAuth2\Provider\Odnoklassniki::NAME => OAuth2\Provider\Odnoklassniki::class,
        OAuth2\Provider\Discord::NAME       => OAuth2\Provider\Discord::class,
        OAuth2\Provider\Reddit::NAME        => OAuth2\Provider\Reddit::class,
        OAuth2\Provider\LinkedIn::NAME      => OAuth2\Provider\LinkedIn::class,
        OAuth2\Provider\Yahoo::NAME         => OAuth2\Provider\Yahoo::class,
        OAuth2\Provider\WordPress::NAME     => OAuth2\Provider\WordPress::class,
        OAuth2\Provider\Meetup::NAME        => OAuth2\Provider\Meetup::class,
        OAuth2\Provider\AnyOAuth::NAME      => OAuth2\Provider\AnyOAuth::class,
        // OpenID
        OpenID\Provider\Steam::NAME         => OpenID\Provider\Steam::class,
        // OpenIDConnect
        OpenIDConnect\Provider\Apple::NAME        => OpenIDConnect\Provider\Apple::class,
        OpenIDConnect\Provider\Google::NAME       => OpenIDConnect\Provider\Google::class,
        OpenIDConnect\Provider\Keycloak::NAME     => OpenIDConnect\Provider\Keycloak::class,
        OpenIDConnect\Provider\AzureAD::NAME      => OpenIDConnect\Provider\AzureAD::class,
    ];

    /**
     * @param array|null $providers Map of provider's name (case-insensitive) to its class, replaces the built-in providers
     */
    public function __construct(?array $providers = null)
    {
        if ($providers) {
            $this->providers = array_change_key_case($providers, CASE_LOWER);
        }
    }

    /**
     * @param string $id
     * @return bool
     */
    public function has(string $id): bool
    {
        return isset($this->providers[strtolower($id)]);
    }

    /**
     * @param string $id
     * @param array $parameters
     * @param Service $service
     * @return \SocialConnect\Provider\AbstractBaseProvider
     */
    public function factory(string $id, array $parameters, Service $service): AbstractBaseProvider
    {
        $id = strtolower($id);

        if (!isset($this->providers[$id])) {
            throw new LogicException('Provider with $id = ' . $id . ' doest not exist');
        }

        /** @var string $providerClassName */
        $providerClassName = $this->providers[$id];

        /** @var \SocialConnect\Provider\AbstractBaseProvider $provider */
        $provider = new $providerClassName(
            $service->getHttpStack(),
            $service->getSession(),
            array_merge(
                $parameters,
                $service->getConfig()
            )
        );

        return $provider;
    }

    /**
     * Register new provider to Provider's collection
     *
     * @param string $providerName Case-insensitive, an already registered provider with the same name will be replaced
     * @param string $providerClass
     */
    public function register(string $providerName, string $providerClass): void
    {
        $this->providers[strtolower($providerName)] = $providerClass;
    }
}
