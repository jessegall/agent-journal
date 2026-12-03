<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Shell\Policies\ProcessAdministrationPolicy;
use App\Shell\Resources\ProposalReceipt;

/**
 * A project owner restores an earlier approved revision of a rule: it becomes a new proposal that still needs
 * approval.
 *
 * @extends Command<ProposalReceipt>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class RestoreShellRuleCommand extends Command
{
    public function __construct(
        public string $classificationRuleId,
        public int $fromRevision,
        public int $expectedRevision,
        public string $requestId,
    ) {}
}
