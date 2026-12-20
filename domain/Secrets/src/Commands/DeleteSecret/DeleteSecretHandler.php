<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\DeleteSecret;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Secrets\Jobs\EraseSecretValue;
use Domain\Secrets\Models\Secret;
use Generator;

#[Handles(DeleteSecretCommand::class)]
final readonly class DeleteSecretHandler extends CommandHandler
{
    /**
     * Deletes the secret and erases its value.
     *
     * @param  Secret  $secret
     * @param  Actor  $actor
     * @return Generator<mixed, EraseSecretValue, mixed, Secret>
     */
    public function handle(Secret $secret, Actor $actor): Generator
    {
        $secret->remove($actor);

        yield new EraseSecretValue($secret->reference);

        return $secret;
    }
}
