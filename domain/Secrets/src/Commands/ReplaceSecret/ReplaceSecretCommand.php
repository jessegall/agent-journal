<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\ReplaceSecret;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Secrets\Commands\SecretCommand;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Resources\SecretResource;

/**
 * Gives a secret another value, under the same name and token.
 *
 * @extends SecretCommand<SecretResource>
 */
#[InternalCommand]
final readonly class ReplaceSecretCommand extends SecretCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Secret::class)]
        public string $secretId,
        public SecretValueData $data,
    ) {}
}
