<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationDraft;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Runs a complete draft once, now, without turning it on. The same request runs it once.
 *
 * @extends AutomationCommand<DraftRunData>
 */
#[PageCommand]
#[Policy(AutomationDraft::class, Authorize::Update)]
final readonly class RunAutomationDraftCommand extends AutomationCommand
    implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public int $version,
        public RunNowData $data,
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
