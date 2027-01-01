<?php

declare(strict_types=1);

namespace App\Engine\Storage\Commands\ClearStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Storage\Jobs\ClearStorageKind;
use Generator;

#[Handles(ClearStorageCommand::class)]
final readonly class ClearStorageHandler extends CommandHandler
{
    /**
     * Has a worker clear it, as Docker takes its time.
     */
    public function handle(ClearStorageCommand $command): Generator
    {
        yield new ClearStorageKind($command->kind);
    }
}
