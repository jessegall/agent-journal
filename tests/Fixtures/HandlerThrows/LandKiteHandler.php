<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerThrows;

use RuntimeException;

#[Handles(LandKiteCommand::class)]
final readonly class LandKiteHandler
{
    public function handle(LandKiteCommand $command): void
    {
        if ($command->height > 10) {
            throw new RuntimeException('too high');
        }
    }
}
