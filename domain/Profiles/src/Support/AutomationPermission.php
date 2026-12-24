<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ChecksAutomationPermission;
use Override;

/**
 * Applies the current profile's journal-tool permission to unattended work.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationPermission implements ChecksAutomationPermission
{
    public function __construct(private HoldingProfiles $profiles) {}

    #[Override]
    public function allows(string $actorId, string $tool): bool
    {
        foreach ($this->profiles->holding($actorId) as $profile) {
            if ($profile->access->refusalOfJournalTool($tool)->isDefined()) {
                return false;
            }
        }

        return true;
    }
}
