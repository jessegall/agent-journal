<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGitServer;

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
use Domain\Integrations\Dto\SealedGitServer;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;
use Override;

/**
 * @implements StagesData<ConnectGitServerCommand>
 */
#[Handles(ConnectGitServerCommand::class)]
final readonly class ConnectGitServerHandler extends CommandHandler implements StagesData
{
    public function __construct(private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  ConnectGitServerCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The key of the sign-in sealed for the signed-in actor.
     *
     * @param  ConnectGitServerCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(ConnectGitServerCommand $command, Closure $seal): Option
    {
        $owner = IntegrationAccount::secretOwnerOf($command->authenticatedActorId, $command->provider);

        return new Some($seal($command->signIn->key, $owner));
    }

    /**
     * Gives the sealed key to a new account, or to the one of the same user name at that server, whose old key is erased.
     *
     * @param  ConnectGitServerCommand  $command
     * @param  Actor  $actor
     * @param  StagedSeal<string>  $seal
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(ConnectGitServerCommand $command, Actor $actor, StagedSeal $seal): Generator
    {
        $details = $command->signIn->details;
        $refusal = IntegrationAccountRefused::unavailable();
        $server = $details->server->getOrThrow($refusal);
        $username = $details->username->getOrThrow($refusal);
        $reference = $seal->take()->get();

        $sealed = new SealedGitServer($command->provider, $server, $username, $reference, $command->details);
        $accounts = IntegrationAccount::query()->forActorId($actor->actorId())->onServerAs($server, $username);

        foreach ($accounts->option() as $account) {
            yield new EraseAccountToken($account->takeKeyOf($sealed));

            return $account;
        }

        return IntegrationAccount::createOnServer($actor, $sealed);
    }
}
