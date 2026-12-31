<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Changes what an automation is called, when it runs and what it does.
 *
 * @extends AutomationCommand<AutomationResource>
 */
#[PageCommand]
#[Policy(Automation::class, Authorize::Update)]
final readonly class UpdateAutomationCommand extends AutomationCommand
    implements AuthenticatedCommand, ChangesAutomation, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public UpdateAutomationData $data,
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
