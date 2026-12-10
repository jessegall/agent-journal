<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Enums\ShellDialect;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * @extends ProcessCommand<RecordedProcessRunData>
 */
#[HandledBy(RecordProcessRunHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Execute)]
final readonly class RecordProcessRunCommand extends ProcessCommand
{
    public function __construct(
        public ShellDialect $dialect,
        public string $line,
        public string $folder,
        public string $requestKey,
        public ProjectSelection $projects,
    ) {}
}
