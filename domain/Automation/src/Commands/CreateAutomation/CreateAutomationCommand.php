<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Resources\AutomationResource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Makes an automation, which is on at once.
 *
 * @extends AutomationCommand<AutomationResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
final readonly class CreateAutomationCommand extends AutomationCommand
    implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    /**
     * @param  CreateAutomationData  $data
     * @param  bool  $isCheck  whether it only runs a read-only command its user approves, and opens what waits for it
     */
    public function __construct(
        public CreateAutomationData $data,
        public bool $isCheck = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return ! $this->isCheck;
    }
}
