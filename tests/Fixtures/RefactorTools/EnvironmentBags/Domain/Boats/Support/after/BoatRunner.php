<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
/**
 * Runs a boat in a container.
 */
final class BoatRunner
{
    /**
     * Runs the boat with the environment.
     *
     * @param string $image
     * @param EnvironmentVariableBag $environment
     * @return void
     */
    public function run(string $image, EnvironmentVariableBag $environment): void {}

    /**
     * Sends the entries Docker's API takes.
     *
     * @param  list<string>  $environment
     * @return void
     */
    public function send(array $environment): void {}
}
