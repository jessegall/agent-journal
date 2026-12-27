<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Deletes an account, fails the project folders its unfinished clones were filling, and erases its sealed token, which
 * its service ends as well when that was chosen.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[Atomic]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(IntegrationAccount::class, Authorize::Delete)]
final readonly class DeleteIntegrationAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public bool $endsKey = false,
    ) {}
}
