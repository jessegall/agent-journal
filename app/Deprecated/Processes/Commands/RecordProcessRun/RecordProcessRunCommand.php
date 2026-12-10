<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordProcessRun;

use App\Deprecated\Processes\Data\RecordedProcessRunData;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\ProcessCommand;

/**
 * @extends ProcessCommand<RecordedProcessRunData>
 *
 * @deprecated
 */
final readonly class RecordProcessRunCommand extends ProcessCommand
{
    public function __construct(
        public ShellDialect $dialect,
        public string $line,
        public string $folder,
        public string $requestKey,
        public string $projectSelectionKey,
    ) {}
}
