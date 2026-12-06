<?php

declare(strict_types=1);

namespace Tests\Support\Docker;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;

final readonly class ContainerInventoryRecording
{
    /**
     * @param  non-empty-list<AgentContainerRecording>  $containers
     */
    public function __construct(private array $containers) {}

    public function install(): void
    {
        Http::fake($this->reply(...));
    }

    private function reply(Request $request): mixed
    {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        if ($path === '/info') {
            return $this->containers[0]->replay($request);
        }

        if ($path === '/containers/json') {
            $summaries = array_map(static fn (AgentContainerRecording $container) => $container->summary(), $this->containers);

            return Http::response(array_values(array_filter($summaries)));
        }

        foreach ($this->containers as $container) {
            $prefix = '/containers/'.$container->containerId;

            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return $container->replay($request);
            }
        }

        throw new LogicException($path);
    }
}
