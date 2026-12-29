<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\ReplaceSecret;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Secrets\Dto\SealedSecret;
use Domain\Secrets\Jobs\EraseSecretValue;
use Domain\Secrets\Models\Secret;
use Generator;
use Override;

/**
 * @implements StagesData<ReplaceSecretCommand>
 */
#[Handles(ReplaceSecretCommand::class)]
final readonly class ReplaceSecretHandler extends CommandHandler implements StagesData
{
    public function __construct(private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  ReplaceSecretCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The value sealed for the signed-in actor.
     *
     * @param  ReplaceSecretCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(ReplaceSecretCommand $command, Closure $seal): Option
    {
        $owner = SealedSecret::ownerOf($command->authenticatedActorId);

        return new Some($seal($command->data->value, $owner));
    }

    /**
     * Saves the reference of the sealed new value, and erases the value it had.
     *
     * @param  Secret  $secret
     * @param  Actor  $actor
     * @param  StagedSeal<string>  $seal
     * @return Generator<mixed, EraseSecretValue, mixed, Secret>
     */
    public function handle(Secret $secret, Actor $actor, StagedSeal $seal): Generator
    {
        $reference = $secret->reference;

        $secret->replace($actor, new SealedSecret($secret->name, $seal->take()->get()));

        yield new EraseSecretValue($reference);

        return $secret;
    }
}
