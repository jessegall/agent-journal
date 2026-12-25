<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\DeleteSecretsOfUser;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Secrets\Commands\SecretCommand;

/**
 * Deletes every secret of a user that is gone, with its value. Nobody takes them over: a key stays with who gave it.
 *
 * @extends SecretCommand<null>
 */
#[InternalCommand]
final readonly class DeleteSecretsOfUserCommand extends SecretCommand
{
    public function __construct(public string $ownerActorId) {}
}
