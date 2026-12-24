<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

error_reporting(-1);
ini_set('display_errors', '1');

foreach ([__DIR__ . '/../vendor/autoload.php', __DIR__ . '/vendor/autoload.php'] as $autoload) {
    if (!is_file($autoload)) {
        http_response_code(500);
        exit('Dependencies are missing, run `composer install` in the project root and in the example directory.');
    }

    require_once $autoload;
}

// Copy config.php.dist to config.php and fill in credentials of the providers that you need
$configureProviders = require is_file(__DIR__ . '/config.php')
    ? __DIR__ . '/config.php'
    : __DIR__ . '/config.php.dist';

/**
 * You can use any PSR-18 HTTP client and PSR-17 factories, this example uses Guzzle
 *
 * Providers like OpenID & OpenIDConnect request a specification (and JWK(s) for OpenIDConnect).
 * It's not a good idea to request it every time, because it's an unneeded round trip to the server,
 * in production we suggest you to use a client that caches responses for them.
 */
$httpClient = new \GuzzleHttp\Client();
$httpFactory = new \GuzzleHttp\Psr7\HttpFactory();

/**
 * By default collection factory is null, in this case Auth\Service will create
 * a new instance of \SocialConnect\Auth\CollectionFactory
 * you can use custom or register another providers by CollectionFactory instance
 */
$collectionFactory = null;

$service = new \SocialConnect\Auth\Service(
    new \SocialConnect\Common\HttpStack(
        $httpClient,
        $httpFactory,
        $httpFactory
    ),
    new \SocialConnect\Provider\Session\Session(),
    $configureProviders,
    $collectionFactory
);

/**
 * Capture everything that $callback prints to the body of the response
 */
$render = function (ResponseInterface $response, callable $callback): ResponseInterface {
    ob_start();

    try {
        $callback();
    } finally {
        $output = ob_get_clean();
    }

    $response->getBody()->write($output);

    return $response;
};

$app = \Slim\Factory\AppFactory::create();
$app->addErrorMiddleware(true, true, true);

$app->any('/dump', function (ServerRequestInterface $request, ResponseInterface $response) use ($render) {
    return $render($response, function () {
        dump($_POST);
        dump($_GET);
        dump($_SERVER);
    });
});

$app->get('/auth/cb/{provider}/', function (ServerRequestInterface $request, ResponseInterface $response, array $args) use ($service, $render) {
    $provider = strtolower($args['provider']);

    if (!$service->has($provider)) {
        throw new \Exception('Wrong $provider passed in url : ' . $provider);
    }

    $provider = $service->getProvider($provider);

    return $render($response, function () use ($provider, $request) {
        $accessToken = $provider->getAccessTokenByRequestParameters($request->getQueryParams());
        dump($accessToken);

        dump($accessToken->getUserId());
        dump($accessToken->getExpires());

        $user = $provider->getIdentity($accessToken);
        dump($user);
    });
});

$app->get('/', function (ServerRequestInterface $request, ResponseInterface $response) use ($configureProviders, $render) {
    return $render($response, function () use ($configureProviders) {
        require __DIR__ . '/page.php';
    });
});

$app->post('/', function (ServerRequestInterface $request, ResponseInterface $response) use ($service) {
    try {
        $providerName = $request->getParsedBody()['provider'] ?? null;
        if (!is_string($providerName) || $providerName === '') {
            throw new \Exception('No provider passed in POST Request');
        }

        return $response
            ->withHeader('Location', $service->getProvider($providerName)->makeAuthUrl())
            ->withStatus(302);
    } catch (\Exception $e) {
        $response->getBody()->write(htmlspecialchars($e->getMessage()));

        return $response->withStatus(400);
    }
});

$app->run();
