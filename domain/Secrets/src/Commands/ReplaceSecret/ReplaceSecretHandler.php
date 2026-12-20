<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\ReplaceSecret;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Jobs\EraseSecretValue;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\SecretSeal;
use Generator;

#[Handles(ReplaceSecretCommand::class)]
final readonly class ReplaceSecretHandler extends CommandHandler
{
    public function __construct(private SecretSeal $seal) {}

    /**
     * Seals the new value, saves its reference, and erases the value it had.
     *
     * @param  Secret  $secret
     * @param  Actor  $actor
     * @param  SecretValueData  $data
     * @return Generator<mixed, EraseSecretValue, mixed, Secret>
     */
    public function handle(Secret $secret, Actor $actor, SecretValueData $data): Generator
    {
        $reference = $secret->reference;

        $secret->replace($actor, $this->seal->sealed($secret->name, $data, $actor));

        yield new EraseSecretValue($reference);

        return $secret;
    }
}
