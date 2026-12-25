<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteAccountsOfUser;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;

/**
 * Deletes every account of a user that is gone, with its sign-in. Nobody takes them over: a key stays with who gave it.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[InternalCommand]
final readonly class DeleteAccountsOfUserCommand extends IntegrationAccountCommand
{
    public function __construct(public string $ownerActorId) {}
}
