<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\GitReadRefused;
use App\Connections\Integrations\Enums\GitOperation;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Projects\ProjectImport;

/**
 * Checks a lease against the durable state on every read: the import still runs the leased attempt, the account is
 * still connected at the leased generation, and the repository still lies on the account's instance. It answers the
 * provider address of the operation, which is the leased repository and nothing else.
 */
final readonly class GitRepositoryAccess
{
    public function addressFor(GitTransferLease $lease, GitOperation $operation): string
    {
        $import = ProjectImport::query()->findOrFail($lease->import_id);
        $account = IntegrationAccount::query()->findOrFail($lease->integration_account_id);
        $application = IntegrationApplication::query()->findOrFail($account->application_id);

        $isCurrent = $import->attempt === $lease->attempt
            && ! $import->isReady()
            && $account->status === IntegrationAccountStatus::Active
            && $account->generation === $lease->account_generation;

        if (! $isCurrent) {
            throw GitReadRefused::stale();
        }

        $repository = InstanceBase::fromHttps($application->canonical_base)->repositoryAt($lease->repository);

        return $repository.$operation->path();
    }
}
