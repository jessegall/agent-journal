<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Resources\RepositoryImportResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The reads and writes of the Integrations domain.
 */
final readonly class IntegrationsStore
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
        return IntegrationAccount::query()->withId($id)->firstOrFail();
    }

    /**
     * The account waiting for the one-time code, if the code is right and has not run out.
     *
     * @return Option<IntegrationAccount>
     */
    public function findWaitingOnCode(string $code): Option
    {
        $digest = IntegrationAccount::digestOf($code);

        $account = IntegrationAccount::query()->waitingOnDigest($digest)->first();

        return Option::fromValue($account);
    }

    /**
     * Every account, newest number first, for a list page to page.
     *
     * @return Builder<IntegrationAccount>
     */
    public function listQuery(): Builder
    {
        return IntegrationAccount::query()->newestNumberFirst();
    }

    /**
     * The import with the id, if there is one.
     *
     * @return Option<RepositoryImport>
     */
    public function findImport(string $id): Option
    {
        return RepositoryImport::findById($id);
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
            $actor->getKey(),
            $accountId,
            $data,
        ));
    }

    /**
     * Deletes the account.
     */
    public function delete(Actor $actor, string $accountId): void
    {
        $this->commands->dispatch(new DeleteIntegrationAccountCommand($actor->getKey(), $accountId));
    }

    /**
     * Creates an import of a repository the account can read and gives back its resource.
     */
    public function createImport(
        Actor $actor,
        string $accountId,
        CreateRepositoryImportData $data,
    ): RepositoryImportResource {
        return $this->commands->dispatch(new CreateRepositoryImportCommand(
            $actor->getKey(),
            $accountId,
            $data,
        ));
    }

    /**
     * Updates the import and gives back its resource.
     */
    public function updateImport(
        Actor $actor,
        string $importId,
        UpdateRepositoryImportData $data,
    ): RepositoryImportResource {
        return $this->commands->dispatch(new UpdateRepositoryImportCommand(
            $actor->getKey(),
            $importId,
            $data,
        ));
    }
}
