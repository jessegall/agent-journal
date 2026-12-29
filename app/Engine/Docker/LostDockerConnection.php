<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;

/**
 * Whether a failed request is one to a Docker that nothing could connect to.
 */
final readonly class LostDockerConnection
{
    /**
     * Whether no connection to the Docker Engine could be made; a request it took and never answered is not one.
     */
    public static function is(ConnectionException $failure): bool
    {
        $cause = $failure->getPrevious();

        return $cause instanceof ConnectException && $cause->getRequest()->getUri()->getHost() === DockerClient::HOST;
    }
}
