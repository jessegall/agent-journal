<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationDraft;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\AutomationDraft;

/**
 * Runs a complete draft once, now, without turning it on. The same request runs it once.
 *
 * @extends AutomationCommand<DraftRunData>
 */
#[PageCommand]
final readonly class RunAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand, ChangesDraft
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public int $version,
        public RunNowData $data,
    ) {}
}
