<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\BeginCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Counts the time of a reserved check from now, as its job begins.
 *
 * @extends AutomationCommand<void>
 */
#[InternalCommand]
final readonly class BeginCheckCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public string $attempt,
    ) {}
}
