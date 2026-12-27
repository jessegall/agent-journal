<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunCheck;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Models\Automation;

/**
 * Requests one check of the displayed definition. @extends AutomationCommand<void>
 */
#[PageCommand]
#[Policy(Automation::class, Authorize::Update)]
final readonly class RunCheckCommand extends AutomationCommand implements AuthenticatedCommand, ChangesAutomation
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public int $version,
    ) {}
}
