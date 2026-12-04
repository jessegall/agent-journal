<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Enums\ShellDialect;
use App\Processes\Policies\ProcessPolicy;

/**
 * @extends Command<RecordedProcessRunData>
 */
#[Authorize(ProcessPolicy::class, AccessType::Execute)]
final readonly class RecordProcessRunCommand extends Command
{
    public function __construct(
        public string $line,
        public ShellDialect $dialect,
        public string $folder,
        public string $requestKey,
    ) {}
}
