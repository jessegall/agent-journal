<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Str;

/**
 * Counts the containers of a worker that run during an update, from the calls a made-up Docker got.
 */
trait CountsRunningWorkers
{
    /**
     * The fewest containers of a service with one container that ran at any moment of the calls.
     *
     * @param  list<string>  $calls
     * @param  string  $service
     * @param  string  $container  the one that ran before the update
     * @return int
     */
    private function fewestRunning(array $calls, string $service, string $container): int
    {
        $running = 1;
        $fewest = 1;
        $isOldRunning = true;

        foreach ($calls as $call) {
            if (str_ends_with($call, "--scale {$service}=2 {$service}")) {
                $running++;
            } elseif ($call === "stop {$container}") {
                $running--;
                $isOldRunning = false;
            } elseif ($isOldRunning && $this->makesAnew($call, $service)) {
                // Compose stops the old container before the new one runs.
                $fewest = 0;
            }

            $fewest = min($fewest, $running);
        }

        return $fewest;
    }

    /**
     * Whether the call starts the service in a way that replaces a container of an older definition.
     */
    private function makesAnew(string $call, string $service): bool
    {
        if (! str_contains($call, ' up -d ') || str_contains($call, '--no-recreate')) {
            return false;
        }

        return in_array($service, explode(' ', Str::after($call, ' up -d ')), true);
    }
}
