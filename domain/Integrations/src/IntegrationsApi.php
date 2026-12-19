<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Integrations domain.
 */
final readonly class IntegrationsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The account with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<IntegrationAccountResource>
     */
    public function find(string $id): Option
    {
        return IntegrationAccount::findById($id)->map(
            static fn (
                IntegrationAccount $integrationAccount,
            ): IntegrationAccountResource => $integrationAccount->asResource(),
        );
    }

    /**
     * Returns the account with the id, and fails when there is none.
     */
    public function findOrFail(string $id): IntegrationAccountResource
    {
        return IntegrationAccount::query()->findOrFail($id)->asResource();
    }

    /**
     * The account waiting for the one-time code, if the code is right and has not run out.
     *
     * @param  string  $code
     * @return Option<IntegrationAccountResource>
     */
    public function findWaitingOnCode(string $code): Option
    {
        return IntegrationAccount::query()
            ->waitingOnCode($code)
            ->option()
            ->map(
                static fn (IntegrationAccount $account): IntegrationAccountResource => $account->asResource(),
            );
    }

    // ----------[ Writes ]----------

    /**
     * Creates a waiting account for the actor and gives back its resource, with the line that connects it.
     *
     * @param  string  $provider
     * @param  string|Optional  $approval
     * @param  Option<string>  $token
     * @return IntegrationAccountResource
     */
    public function create(
        string $provider,
        string|Optional $approval = new Optional(),
        Option $token = new None(),
    ): IntegrationAccountResource {
        $data = CreateIntegrationAccountData::from(
            [
                'provider' => $provider,
                'token' => $token,
                'approval' => $approval,
            ],
        );

        return $this->commands->dispatch(new CreateIntegrationAccountCommand($data));
    }

    /**
     * Connects the waiting account with its token, as the actor the account belongs to.
     */
    public function update(
        string $accountId,
        string $code,
        string $token,
        string|Optional $approval = new Optional(),
    ): IntegrationAccountResource {
        $data = UpdateIntegrationAccountData::from([
            'code' => $code,
            'token' => $token,
            'approval' => $approval,
        ]);

        return $this->commands->dispatch(new UpdateIntegrationAccountCommand($accountId, $data));
    }

    /**
     * Deletes the account.
     */
    public function delete(string $accountId): void
    {
        $this->commands->dispatch(new DeleteIntegrationAccountCommand($accountId));
    }
}
