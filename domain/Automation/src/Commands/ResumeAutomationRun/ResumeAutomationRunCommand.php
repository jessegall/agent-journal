<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\ResumeAutomationRun;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\AutomationCommand;

/**
 * Continues a waiting run in the live turn of its assigned actor; nothing once that turn is over.
 *
 * @extends AutomationCommand<null>
 */
#[InternalCommand]
final readonly class ResumeAutomationRunCommand extends AutomationCommand
{
    public function __construct(public string $runId, public int $version, public RunOrigin $origin) {}
}
