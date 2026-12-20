<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\CreateSecret;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\SecretSeal;

#[Handles(CreateSecretCommand::class)]
final readonly class CreateSecretHandler extends CommandHandler
{
    public function __construct(private SecretSeal $seal) {}

    /**
     * Seals the value and saves its reference under the name.
     */
    public function handle(Actor $actor, CreateSecretData $data): Secret
    {
        return Secret::create($actor, $this->seal->sealed($data->name, $data->secret, $actor));
    }
}
