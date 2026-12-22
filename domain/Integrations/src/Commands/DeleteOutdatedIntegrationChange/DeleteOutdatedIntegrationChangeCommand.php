<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteOutdatedIntegrationChange;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationChangeCommand;
use Domain\Integrations\Models\IntegrationChange;

/**
 * Deletes a change of a connected service once it is older than the journal keeps them.
 *
 * @extends IntegrationChangeCommand<bool>
 */
#[InternalCommand]
final readonly class DeleteOutdatedIntegrationChangeCommand extends IntegrationChangeCommand
{
    public function __construct(
        #[Target(IntegrationChange::class)]
        public string $changeId,
    ) {}
}
