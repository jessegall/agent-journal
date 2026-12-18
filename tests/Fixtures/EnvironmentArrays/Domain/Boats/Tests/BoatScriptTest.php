<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnvironmentArrays\Domain\Boats\Tests;

/**
 * Runs the boat script as a process.
 */
final class BoatScriptTest
{
    /**
     * Runs the script with the environment.
     *
     * @param  array<string, string>  $environment
     * @return void
     */
    private function script(array $environment): void
    {
        $environment = ['HOME' => '/tmp'];
    }
}
