<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions\Commands\ClearShelf;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Tests\Fixtures\ConfirmedActions\ClearedShelves;

#[Handles(ClearShelfCommand::class)]
final readonly class ClearShelfHandler extends CommandHandler
{
    public function __construct(private ClearedShelves $cleared) {}

    public function handle(ClearShelfCommand $command): void
    {
        $this->cleared->add($command->shelf);
    }
}
