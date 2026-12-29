<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ChecksAutomationPermission;
use Override;

/**
 * Applies the current profile's journal-tool permission to unattended work.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationPermission implements ChecksAutomationPermission
{
    public function __construct(private AgentAccessReader $access, private CommandRules $commands) {}

    #[Override]
    public function allows(string $actorId, string $tool): bool
    {
        return $this->access->accessOf($actorId)->refusalOfJournalTool($tool)->isEmpty();
    }

    #[Override]
    public function refusalOfCommand(string $actorId, string $command): Option
    {
        return $this->commands->refusalOf($actorId, $command);
    }
}
