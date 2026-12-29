<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Dto\KeyPermit;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Lists the repositories an account reads at its service, for the pickers. The list is kept a minute, so typing in the
 * search of a picker requests it once.
 */
#[Scoped]
final readonly class AccountRepositoryReader
{
    /**
     * How long a list is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 60;

    public function __construct(
        private VersionControlFinder $services,
        private CacheManager $cache,
    ) {}

    /**
     * The repositories of the account, most recently updated first, whose names hold the words; empty for a
     * service without a list, and refused when the service does not give it.
     *
     * @param  KeyPermit  $permit
     * @param  Option<string>  $words
     * @return list<AccountRepositoryData>
     */
    public function repositoriesOf(KeyPermit $permit, Option $words = new None()): array
    {
        $repositories = [];

        foreach ($this->serviceOf($permit) as $service) {
            $named = array_filter($this->listOf($service, $permit), self::nameHolds(?, $words));

            array_push($repositories, ...array_map(AccountRepositoryData::listed(?, $service->icon()), $named));
        }

        return $repositories;
    }

    /**
     * Whether the account may read more repositories than are listed.
     */
    public function isCutOff(KeyPermit $permit): bool
    {
        return $this->serviceOf($permit)->filter(
            fn (RepositoryListReader $service): bool => (
                count($this->listOf($service, $permit)) >= RepositoryListReader::COUNT_LIMIT
            ),
        )->isDefined();
    }

    /**
     * The service of the account; none for one that lists no repositories.
     *
     * @param  KeyPermit  $permit
     * @return Option<RepositoryListReader>
     */
    private function serviceOf(KeyPermit $permit): Option
    {
        $service = $this->services->get($permit->provider);

        if (! $service instanceof RepositoryListReader) {
            return new None();
        }

        return new Some($service);
    }

    /**
     * The repositories of the account, read again once a minute has passed.
     *
     * @param  RepositoryListReader  $service
     * @param  KeyPermit  $permit
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    private function listOf(RepositoryListReader $service, KeyPermit $permit): array
    {
        $reference = $permit->referenceFor($permit->host());

        return $this->cache->remember(
            "listed-repositories:{$reference}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): array => $service->repositoriesOf($permit),
        );
    }

    /**
     * Whether a repository's full name holds the words, in any case; every repository for no words.
     *
     * @param  array{full_name: string}  $repository
     * @param  Option<string>  $words
     * @return bool
     */
    private static function nameHolds(array $repository, Option $words = new None()): bool
    {
        $name = mb_strtolower($repository['full_name']);

        return $words->map(mb_strtolower(...))->map(str_contains($name, ?))->getOrElse(true);
    }
}
