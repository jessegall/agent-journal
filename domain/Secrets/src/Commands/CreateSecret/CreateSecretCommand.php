<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\CreateSecret;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Secrets\Commands\SecretCommand;
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Resources\SecretResource;

/**
 * Saves a value of the actor under a name.
 *
 * @extends SecretCommand<SecretResource>
 */
#[InternalCommand]
final readonly class CreateSecretCommand extends SecretCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateSecretData $data,
    ) {}
}
