<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
/**
 * What a boat is started with.
 */
final readonly class BoatStart
{
    /**
     * @param string $image
     * @param EnvironmentVariableBag $environment what the boat finds in its environment
     */
    public function __construct(
        public string $image,
        public EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
    ) {}
}
