<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RetireShellRule;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A project owner retires an active rule at the revision they expect; processes already started are untouched.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RetireShellRuleCommand extends ShellCommand
{
    public function __construct(
        public string $classificationRuleId,
        public int $expectedRevision,
        public string $reason,
    ) {}
}
