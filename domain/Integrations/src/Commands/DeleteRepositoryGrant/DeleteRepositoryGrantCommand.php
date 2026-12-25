<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteRepositoryGrant;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\RepositoryGrant;

/**
 * Takes a repository back that others reach with the account of the user.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[PageCommand]
#[Policy(RepositoryGrant::class, Authorize::Delete)]
final readonly class DeleteRepositoryGrantCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(RepositoryGrant::class)]
        public string $grantId,
    ) {}
}
