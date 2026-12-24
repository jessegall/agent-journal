<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Resources\AutomationResource;

/**
 * Makes an automation, which is on at once.
 *
 * @extends AutomationCommand<AutomationResource>
 */
#[PageCommand]
final readonly class CreateAutomationCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateAutomationData $data) {}
}
