<?php

declare(strict_types=1);

namespace App\Shell\Commands\RetireShellRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A project owner retires an active rule at the revision they expect; processes already started are untouched.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(RetireShellRuleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class RetireShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $classificationRuleId,
        public int $expectedRevision,
        public string $reason,
    ) {}
}
