<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequests;

use Illuminate\Http\Client\Factory;

/**
 * An exec started by a request written to a socket by hand, beside one sent through the HTTP client.
 */
final readonly class ExecStarter
{
    public function __construct(private Factory $http) {}

    public function startByHand(string $socket, string $execId): void
    {
        $connection = stream_socket_client("unix://{$socket}");
        $request = "POST /exec/{$execId}/start HTTP/1.1\r\nHost: docker\r\n\r\n";

        if ($connection !== false) {
            fwrite($connection, $request);
        }
    }

    public function startThroughTheClient(string $execId): void
    {
        $this->http->post("http://docker/exec/{$execId}/start", ['Detach' => true]);
    }

    public function inspectThroughTheClient(string $execId): void
    {
        $this->http->get("http://docker/exec/{$execId}/json");
    }

    public function stopThroughOneBase(string $containerId): void
    {
        $this->http->baseUrl('http://docker/containers')->post("{$containerId}/stop");
    }
}
