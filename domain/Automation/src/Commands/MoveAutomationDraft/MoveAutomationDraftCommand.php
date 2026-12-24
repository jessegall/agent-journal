<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\MoveAutomationDraft;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Data\MoveAutomationDraftData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Resources\AutomationDraftResource;

/**
 * Has a draft stand in another chat.
 *
 * @extends AutomationCommand<AutomationDraftResource>
 */
#[PageCommand]
final readonly class MoveAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand, ChangesDraft
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public MoveAutomationDraftData $data,
    ) {}
}
