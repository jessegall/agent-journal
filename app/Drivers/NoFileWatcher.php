<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\HookCall;
use Override;

/**
 * The file watcher of the drivers that answer one question of the journal: they change no files.
 */
final readonly class NoFileWatcher implements FileWatcher
{
    #[Override]
    public function changesOf(HookCall $call): array
    {
        return [];
    }
}
