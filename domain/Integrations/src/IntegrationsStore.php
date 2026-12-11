<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use PhpOption\Option;

/**
 * The reads and writes of the Integrations domain.
 */
final readonly class IntegrationsStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The account with the id, if there is one.
     *
     * @return Option<IntegrationAccount>
     */
    public function find(string $id): Option
    {
        return IntegrationAccount::findById($id);
    }

    /**
     * Returns the account with the id, and fails when there is none.
     */
    public function findOrFail(string $id): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($id);
    }

    /**
     * The account waiting for the one-time code, if the code is right and has not run out.
     *
     * @return Option<IntegrationAccount>
     */
    public function findWaitingOnCode(string $code): Option
    {
        $digest = IntegrationAccount::digestOf($code);

        return IntegrationAccount::query()->waitingOnDigest($digest)->option();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a waiting account for the actor and gives back its resource, with the line that connects it.
     */
    public function create(Actor $actor, CreateIntegrationAccountData $data): IntegrationAccountResource
    {
        return $this->commands->dispatch(new CreateIntegrationAccountCommand($actor->getKey(), $data));
    }

    /**
     * Connects the waiting account with its token, as the actor the account belongs to.
     */
    public function update(
        Actor $actor,
        string $accountId,
        UpdateIntegrationAccountData $data,
    ): IntegrationAccountResource {
        return $this->commands->dispatch(new UpdateIntegrationAccountCommand(
            $accountId,
            $data,
        ));
    }

    /**
     * Deletes the account.
     */
    public function delete(Actor $actor, string $accountId): void
    {
        $this->commands->dispatch(new DeleteIntegrationAccountCommand($accountId));
    }
}
