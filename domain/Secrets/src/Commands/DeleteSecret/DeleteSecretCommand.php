<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\DeleteSecret;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Secrets\Commands\SecretCommand;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Resources\SecretResource;

/**
 * Deletes a secret with its value. Its token stays in the messages that hold it.
 *
 * @extends SecretCommand<SecretResource>
 */
final readonly class DeleteSecretCommand extends SecretCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Secret::class)]
        public string $secretId,
    ) {}
}
