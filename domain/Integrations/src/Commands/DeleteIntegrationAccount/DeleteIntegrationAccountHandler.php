<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Contracts\ProjectsApi;
use Generator;

#[Handles(DeleteIntegrationAccountCommand::class)]
final readonly class DeleteIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * Deletes the account after failing the folders its unfinished clones were filling, and erases the token it held,
     * when it held one.
     *
     * @param  IntegrationAccount  $account
     * @return Generator<mixed, EraseAccountToken>
     */
    public function handle(IntegrationAccount $account): Generator
    {
        $reason = new Some(__('integrations.clone.disconnected'));

        foreach ($account->allWaitingImports() as $import) {
            foreach ($import->fill_operation_id as $operationId) {
                $this->projects->failImport($import->project_id->get(), $operationId, $reason);
            }
        }

        $account->delete();

        foreach ($account->secret_reference as $reference) {
            yield new EraseAccountToken($reference);
        }
    }
}
