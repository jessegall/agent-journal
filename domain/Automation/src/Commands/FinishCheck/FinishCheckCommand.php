<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FinishCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Models\Automation;

/**
 * Delivers the outcome of one check attempt. @extends AutomationCommand<void>
 */
#[InternalCommand]
final readonly class FinishCheckCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public string $attempt,
        public int $version,
        public CheckResultData $result,
        public bool $manual = false,
    ) {}
}
