<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Access\Dtos\Admission;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Policies\ProcessPolicy;

/** @extends Command<Admission> */
#[Authorize(ProcessPolicy::class, AccessType::Execute)]
final readonly class RecordProcessRunCommand extends Command
{
    public function __construct(
        public string $line,
        public ExecutionContext $context,
        public string $requestKey,
    ) {}
}
