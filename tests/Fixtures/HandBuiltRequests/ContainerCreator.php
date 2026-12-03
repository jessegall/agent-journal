<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequests;

use Illuminate\Http\Client\Factory;
use JsonSerializable;

/**
 * A container created from a body filled as an array, beside one created from a value that maps its own fields, and
 * an answer decoded by hand beside one read with json().
 */
final readonly class ContainerCreator
{
    public function __construct(private Factory $http) {}

    public function createFromAnArray(string $image): void
    {
        $body = ['Image' => $image];
        $this->http->post('http://docker/containers/create', $body);
    }

    public function createFromItsConfig(JsonSerializable $config): void
    {
        $this->http->post('http://docker/images/create', $config);
    }

    public function idByHand(string $containerId): string
    {
        $body = $this->http->get("http://docker/volumes/{$containerId}")->body();

        return json_decode($body, true)['Id'];
    }

    public function idThroughTheResponse(string $containerId): string
    {
        return $this->http->get("http://docker/networks/{$containerId}")->json('Id');
    }
}
