<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiCommands\Domain\Shades;

use Generator;
use PhpOption\None;
use Tests\Fixtures\RefactorTools\ApiCommands\Domain\Lamps\LampsApi;

final readonly class DrawShadeHandler
{
    public function __construct(private LampsApi $lamps)
    {
    }
    public function handle(string $lampId): Generator
    {
        return yield from $this->stepsOf($lampId);
    }

    private function stepsOf(string $lampId): Generator
    {
        yield $this->lamps->lightLampCommand($lampId, None::create());
    }
}
