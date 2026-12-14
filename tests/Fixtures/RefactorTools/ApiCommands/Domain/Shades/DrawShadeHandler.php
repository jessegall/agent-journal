<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiCommands\Domain\Shades;

use Generator;
use PhpOption\None;
use Tests\Fixtures\RefactorTools\ApiCommands\Domain\Lamps\Commands\LightLampCommand;

final readonly class DrawShadeHandler
{
    public function handle(string $lampId): Generator
    {
        return yield from self::stepsOf($lampId);
    }

    private static function stepsOf(string $lampId): Generator
    {
        yield new LightLampCommand($lampId, None::create());
    }
}
