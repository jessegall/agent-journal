<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\CreateSecret;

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
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Dto\SealedSecret;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * @implements StagesData<CreateSecretCommand>
 */
#[Handles(CreateSecretCommand::class)]
final readonly class CreateSecretHandler extends CommandHandler implements StagesData
{
    public function __construct(private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  CreateSecretCommand  $command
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
     * @param  CreateSecretCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(CreateSecretCommand $command, Closure $seal): Option
    {
        $owner = SealedSecret::ownerOf($command->authenticatedActorId);

        return new Some($seal($command->data->secret->value, $owner));
    }

    /**
     * Saves the reference of the sealed value under the name.
     *
     * @param  Actor  $actor
     * @param  CreateSecretData  $data
     * @param  StagedSeal<string>  $seal
     * @return Secret
     */
    public function handle(Actor $actor, CreateSecretData $data, StagedSeal $seal): Secret
    {
        return Secret::create($actor, new SealedSecret($data->name, $seal->take()->get()));
    }
}
