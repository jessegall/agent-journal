<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Data\IntegrationAccountData;
use App\Connections\Data\IntegrationAccountListData;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Projects\AccountImport;
use App\Projects\Values\RepositoryBinding;
use App\Support\ActorReference;

/**
 * Binds an import to one of the owner's accounts: the account must be the owner's, connected and able to read
 * repositories, and the repository must lie on the exact instance it was approved for. Nothing is borrowed here, so
 * a repository on another instance is refused before any credential is touched.
 */
final readonly class ImportAccounts
{
    public const string CAPABILITY = 'repository.read';

    public function __construct(private IntegrationRegistry $registry) {}

    /**
     * The binding of the account and the canonical address of the repository it reads.
     *
     * @return array{AccountImport, string}
     */
    public function accessFor(ActorReference $owner, string $accountId, string $repository): array
    {
        $account = IntegrationAccount::findOfOwner($accountId, $owner);
        $application = $this->usableApplicationOf($account);
        $instance = InstanceBase::fromHttps($application->canonical_base);

        return [
            new AccountImport($this->bindingOf($account, $application)),
            $instance->repositoryAt($repository),
        ];
    }

    /**
     * The owner's connected accounts an import can read through, oldest first.
     *
     * @return list<IntegrationAccountData>
     */
    public function eligibleOf(ActorReference $owner): array
    {
        $rows = IntegrationAccountListData::fromPage(IntegrationAccount::findPageOf($owner, null))->rows;

        $isEligible = fn (IntegrationAccountData $row) => $row->status === IntegrationAccountStatus::Active
            && $this->registry->get($row->provider)->offers(self::CAPABILITY);

        return array_values(array_filter($rows, $isEligible));
    }

    /**
     * Checks again, at a retry, that the binding still holds: the owner's account, connected, at the same instance.
     */
    public function recheck(ActorReference $owner, RepositoryBinding $binding): void
    {
        $account = IntegrationAccount::findOfOwner($binding->accountId, $owner);
        $application = $this->usableApplicationOf($account);

        if (! $this->bindingOf($account, $application)->isSameAs($binding)) {
            throw IntegrationRefreshPending::notUsable();
        }
    }

    private function bindingOf(IntegrationAccount $account, IntegrationApplication $application): RepositoryBinding
    {
        $instance = InstanceBase::fromHttps($application->canonical_base)->root;

        return new RepositoryBinding($account->id, $application->issuer, $account->subject_id, $instance);
    }

    private function usableApplicationOf(IntegrationAccount $account): IntegrationApplication
    {
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $isOffered = $this->registry->get($application->provider)->offers(self::CAPABILITY);

        if ($account->status !== IntegrationAccountStatus::Active || ! $isOffered) {
            throw IntegrationRefreshPending::notUsable();
        }

        return $application;
    }
}
