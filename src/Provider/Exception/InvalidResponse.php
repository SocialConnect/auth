<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Provider\Exception;

use Psr\Http\Message\ResponseInterface;

class InvalidResponse extends \SocialConnect\Common\Exception
{
    protected readonly ?ResponseInterface $response;

    /**
     * @param string $message
     * @param ResponseInterface|null $response
     */
    public function __construct(string $message = 'API bad response', ?ResponseInterface $response = null)
    {
        parent::__construct($message);

        $this->response = $response;
    }

    /**
     * Get response data.
     *
     * @return ResponseInterface|null
     */
    public function getResponse(): ?ResponseInterface
    {
        return $this->response;
    }
}
