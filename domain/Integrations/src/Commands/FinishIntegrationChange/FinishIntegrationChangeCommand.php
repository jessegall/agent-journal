<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishIntegrationChange;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationChangeCommand;
use Domain\Integrations\Data\FinishIntegrationChangeData;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Resources\IntegrationChangeResource;

/**
 * Keeps what came of a change that was sent.
 *
 * @extends IntegrationChangeCommand<IntegrationChangeResource>
 */
#[InternalCommand]
final readonly class FinishIntegrationChangeCommand extends IntegrationChangeCommand
{
    public function __construct(
        #[Target(IntegrationChange::class)]
        public string $changeId,
        public FinishIntegrationChangeData $data,
    ) {}
}
