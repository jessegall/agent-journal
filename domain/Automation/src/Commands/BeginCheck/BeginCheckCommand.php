<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\BeginCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Tells that the job of a reserved check begins, so its time counts from now. @extends AutomationCommand<void>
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
