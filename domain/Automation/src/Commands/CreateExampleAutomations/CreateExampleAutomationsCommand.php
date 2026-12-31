<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateExampleAutomations;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\CreateExampleAutomationsData;
use Domain\Automation\Data\MadeAutomationsData;

/**
 * Makes an automation of each chosen example, all of them or none, paused until somebody turns them on.
 *
 * @extends AutomationCommand<MadeAutomationsData>
 */
#[PageCommand]
final readonly class CreateExampleAutomationsCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateExampleAutomationsData $data) {}
}
