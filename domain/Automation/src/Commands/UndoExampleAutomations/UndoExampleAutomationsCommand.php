<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UndoExampleAutomations;

use App\Engine\Bus\Attributes\PageCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\UndoExampleAutomationsData;
use Domain\Automation\Data\UndoneAutomationsData;

/**
 * Deletes the automations made from examples together, but for those somebody changed since. One that is already deleted
 * is passed over.
 *
 * @extends AutomationCommand<UndoneAutomationsData>
 */
#[PageCommand]
final readonly class UndoExampleAutomationsCommand extends AutomationCommand
{
    public function __construct(public UndoExampleAutomationsData $data) {}
}
