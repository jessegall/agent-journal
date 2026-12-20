<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequests;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

/**
 * Speaks HTTP/1.1 through the client.
 */
final readonly class ClientRequest
{
    public function __construct(private Factory $http) {}

    public function send(string $socket): Response
    {
        return $this->http->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]])->get('http://docker/version');
    }
}
