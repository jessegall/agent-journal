<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\HandAutomationDraft;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Data\HandAutomationDraftData;
use Domain\Automation\Models\AutomationDraft;

/**
 * Leaves a draft to the agent of its chat, which fills it in with the user.
 *
 * @extends AutomationCommand<null>
 */
#[Atomic]
#[PageCommand]
final readonly class HandAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand, ChangesDraft
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public HandAutomationDraftData $data,
    ) {}
}
