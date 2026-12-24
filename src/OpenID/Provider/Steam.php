<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OpenID\Provider;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Provider\AccessTokenInterface;
use SocialConnect\Provider\Exception\InvalidAccessToken;
use SocialConnect\Common\Entity\User;

class Steam extends \SocialConnect\OpenID\AbstractProvider
{
    public const string NAME = 'steam';

    /**
     * {@inheritdoc}
     */
    public function getOpenIdUrl(): string
    {
        return 'https://steamcommunity.com/openid/id';
    }

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): string
    {
        return 'https://api.steampowered.com/';
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * {@inheritDoc}
     */
    protected function parseUserIdFromIdentity(string $identity): string
    {
        if (!preg_match('~^https?://steamcommunity\.com/openid/id/(7[0-9]{15,25})$~D', $identity, $matches)) {
            throw new InvalidAccessToken('Unable to find Steam ID inside identity');
        }

        return $matches[1];
    }

    /**
     * {@inheritDoc}
     */
    public function prepareRequest(string $method, string $uri, array &$headers, array &$query, ?AccessTokenInterface $accessToken = null): void
    {
        $query['key'] = $this->consumer->getKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getIdentity(AccessTokenInterface $accessToken): User
    {
        $query = [
            'steamids' => $accessToken->getUserId()
        ];

        $response = $this->request('GET', 'ISteamUser/GetPlayerSummaries/v0002/', $query, $accessToken);

        $hydrator = new ArrayHydrator([
            'steamid' => 'id',
            'personaname' => 'username',
            'realname' => 'fullname',
            'avatarfull' => 'pictureURL',
        ]);

        return $hydrator->hydrate(new User(), $response['response']['players'][0]);
    }
}
