<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Jobs\EndAccountKey;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\UnfinishedCloneEnder;
use Domain\Integrations\Support\UserAccess;
use Generator;

#[Handles(DeleteIntegrationAccountCommand::class)]
final readonly class DeleteIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private UnfinishedCloneEnder $clones, private UserAccess $access) {}

    /**
     * Deletes the account after failing the folders its unfinished clones were filling, and erases the token it held,
     * when it held one; refused when the account got another owner meanwhile.
     *
     * @param  DeleteIntegrationAccountCommand  $command
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @return Generator<mixed, EndAccountKey|EraseAccountToken>
     */
    public function handle(
        DeleteIntegrationAccountCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): Generator {
        $permit = Option::when($command->endsKey, fn (): KeyPermit => $this->access->permitFor($actor, $account));

        $this->clones->endFor($account);

        $account->deleteFor($actor);

        foreach ($account->secret_reference as $reference) {
            yield $permit
                ->map(static fn (KeyPermit $permit): BusMessage => new EndAccountKey($permit, $reference))
                ->getOrCall(static fn (): BusMessage => new EraseAccountToken($reference));
        }
    }
}
