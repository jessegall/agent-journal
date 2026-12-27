<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\SwitchAutomation;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;

/**
 * Switches an automation on or off.
 *
 * @extends AutomationCommand<AutomationResource>
 */
#[PageCommand]
#[Policy(Automation::class, Authorize::Update)]
final readonly class SwitchAutomationCommand extends AutomationCommand implements ChangesAutomation
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public SwitchAutomationData $data,
    ) {}
}
