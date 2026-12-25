<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGitServer;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Dto\SealedGitServer;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GitServerVersionControl;
use Generator;

#[Handles(ConnectGitServerCommand::class)]
final readonly class ConnectGitServerHandler extends CommandHandler
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Seals the key for a new account, or for the one of the same user name at that server, whose old key is erased.
     *
     * @param  ConnectGitServerCommand  $command
     * @param  Actor  $actor
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(ConnectGitServerCommand $command, Actor $actor): Generator
    {
        $details = $command->signIn->details;
        $refusal = IntegrationAccountRefused::unavailable();
        $server = $details->server->getOrThrow($refusal);
        $username = $details->username->getOrThrow($refusal);

        $owner = IntegrationAccount::secretOwnerOf($actor->actorId(), GitServerVersionControl::KEY);
        $reference = $this->secrets->seal($command->signIn->key, $owner);

        $sealed = new SealedGitServer($server, $username, $reference);
        $accounts = IntegrationAccount::query()->forActorId($actor->actorId())->onServerAs($server, $username);

        foreach ($accounts->option() as $account) {
            yield new EraseAccountToken($account->takeKeyOf($sealed));

            return $account;
        }

        return IntegrationAccount::createOnServer($actor, $sealed);
    }
}
