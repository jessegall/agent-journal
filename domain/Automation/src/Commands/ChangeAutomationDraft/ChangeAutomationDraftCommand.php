<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\ChangeAutomationDraft;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\ChangeAutomationDraftData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Resources\AutomationDraftResource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Saves the changed fields of a draft, and no others.
 *
 * @extends AutomationCommand<AutomationDraftResource>
 */
#[PageCommand]
#[Policy(AutomationDraft::class, Authorize::Update)]
final readonly class ChangeAutomationDraftCommand extends AutomationCommand
    implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public ChangeAutomationDraftData $data,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return true;
    }
}
