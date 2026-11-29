<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Data\IntegrationRepositoryData;
use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;

/**
 * Searches the repositories one of the owner's accounts can read, through the module's declared search: only the
 * account's own results come back, each with a clone address the account's instance owns; anything else the provider
 * answered is dropped.
 */
final readonly class RepositorySearch
{
    public const string OPERATION = 'repository.search';

    public function __construct(private IntegrationOperations $operations) {}

    /**
     * @return list<IntegrationRepositoryData>
     */
    public function matches(ActorReference $owner, string $accountId, string $query, CarbonImmutable $now): array
    {
        $account = IntegrationAccount::findOfOwner($accountId, $owner);
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $instance = InstanceBase::fromHttps($application->canonical_base);
        $rows = $this->operations->runList($owner, $account->id, self::OPERATION, ['query' => $query], $now);
        $matches = [];

        foreach ($rows as $row) {
            try {
                $address = $instance->repositoryAt((string) $row['address']);
            } catch (InstanceAddressRefused) {
                continue;
            }

            $matches[] = IntegrationRepositoryData::from([
                'path' => (string) $row['path'],
                'address' => $address,
                'isPrivate' => $row['visibility'] !== 'public',
            ]);
        }

        return $matches;
    }
}
