<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnvironmentArrays\Domain\Boats;

use App\Engine\Docker\Dto\EnvironmentVariableBag;

/**
 * Runs a boat in a container.
 */
final class BoatRunner
{
    /**
     * Runs the boat with the environment.
     *
     * @param  array<string, string>  $environment
     * @return void
     */
    public function run(
        array $environment,
    ): void {}

    /**
     * Runs the boat at sea.
     */
    public function sail(EnvironmentVariableBag $environment): void {}

    /**
     * Launches the boat.
     */
    public function launch(string $harbour): void
    {
        $environment = ['HARBOUR' => $harbour];

        $this->run($environment);

        $environment = [];
        $environment['HARBOUR'] = $harbour;
    }

    /**
     * The entries Docker's API takes.
     *
     * @param  list<string>  $environment
     * @return void
     */
    public function send(array $environment): void {}
}
