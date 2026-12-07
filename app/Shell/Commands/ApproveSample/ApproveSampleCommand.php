<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveSample;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A project owner approves one evidence sample of a request's exact line under its proposed declaration; the answer
 * is the one-use permit the request's actor runs it with.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(ApproveSampleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class ApproveSampleCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public int $expectedRevision,
        public string $commandDigest,
    ) {}
}
