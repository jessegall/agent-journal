<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\HookCall;
use Override;

/**
 * The file watcher of the drivers that run their program in an agent container: the container scans its working
 * folder after each shell line or edit and reports the changes on its own, so no hook call carries any.
 */
final readonly class FolderScanWatcher implements FileWatcher
{
    #[Override]
    public function changesOf(HookCall $call): array
    {
        return [];
    }
}
