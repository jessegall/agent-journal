<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

/**
 * What a boat is started with.
 */
final readonly class BoatStart
{
    /**
     * @param  string  $image
     * @param  array<string, string>  $environment  what the boat finds in its environment
     */
    public function __construct(
        public string $image,
        public array $environment = [],
    ) {}
}
