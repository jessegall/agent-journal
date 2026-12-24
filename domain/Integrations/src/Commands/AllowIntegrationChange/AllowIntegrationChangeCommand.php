<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowIntegrationChange;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationChangeCommand;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Resources\IntegrationChangeResource;

/**
 * Allows a prepared change, which is then sent once.
 *
 * @extends IntegrationChangeCommand<IntegrationChangeResource>
 */
#[PageCommand]
#[Policy(IntegrationChange::class, Authorize::Update)]
final readonly class AllowIntegrationChangeCommand extends IntegrationChangeCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationChange::class)]
        public string $changeId,
    ) {}
}
