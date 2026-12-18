<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

/**
 * Runs a boat in a container.
 */
final class BoatRunner
{
    /**
     * Runs the boat with the environment.
     *
     * @param  string  $image
     * @param  array<string, string>  $environment
     * @return void
     */
    public function run(string $image, array $environment): void {}

    /**
     * Sends the entries Docker's API takes.
     *
     * @param  list<string>  $environment
     * @return void
     */
    public function send(array $environment): void {}
}
