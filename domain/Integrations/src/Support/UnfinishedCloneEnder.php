<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Some;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Contracts\ProjectsApi;

/**
 * Ends the clones an account did not finish, as no key is left to go on with.
 */
final readonly class UnfinishedCloneEnder
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * Fails each project folder the account was still filling.
     */
    public function endFor(IntegrationAccount $account): void
    {
        $reason = new Some(__('integrations.clone.disconnected'));

        foreach ($account->allWaitingImports() as $import) {
            foreach ($import->fill_operation_id as $operationId) {
                $this->projects->failImport($import->project_id->get(), $operationId, $reason);
            }
        }
    }
}
