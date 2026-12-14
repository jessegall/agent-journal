<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiCommands\Domain\Lamps\Commands;

use PhpOption\Option;

final readonly class LightLampCommand
{
    /**
     * @param  Option<string>  $colour
     */
    public function __construct(
        public string $lampId,
        public Option $colour,
    ) {}
}
