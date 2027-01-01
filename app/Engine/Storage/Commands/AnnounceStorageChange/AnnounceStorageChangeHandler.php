<?php

declare(strict_types=1);

namespace App\Engine\Storage\Commands\AnnounceStorageChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Storage\Events\StorageChanged;
use Generator;

#[Handles(AnnounceStorageChangeCommand::class)]
final readonly class AnnounceStorageChangeHandler extends CommandHandler
{
    /**
     * Raises the change, so every open page that shows it reads it again.
     */
    public function handle(): Generator
    {
        yield new StorageChanged();
    }
}
