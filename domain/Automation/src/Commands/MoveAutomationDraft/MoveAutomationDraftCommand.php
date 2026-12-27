<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\MoveAutomationDraft;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\MoveAutomationDraftData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Resources\AutomationDraftResource;

/**
 * Has a draft stand in another chat.
 *
 * @extends AutomationCommand<AutomationDraftResource>
 */
#[PageCommand]
#[Policy(AutomationDraft::class, Authorize::Update)]
final readonly class MoveAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public MoveAutomationDraftData $data,
    ) {}
}
