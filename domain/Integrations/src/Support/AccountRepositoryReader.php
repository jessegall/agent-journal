<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Data\ListedRepositoryData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ProviderRead;
use Illuminate\Container\Attributes\Scoped;

/**
 * Lists the repositories an account reads at its service, for the pickers, from what a worker read in the last minute.
 */
#[Scoped]
final readonly class AccountRepositoryReader
{
    public function __construct(
        private VersionControlFinder $services,
        private ProviderReadCache $reads,
    ) {}

    /**
     * The repositories of the account, most recently updated first, whose names hold the words; none while they are
     * read, empty for a service without a list, and refused when the service does not give them.
     *
     * @param  KeyPermit  $permit
     * @param  Option<string>  $words
     * @return Option<list<AccountRepositoryData>>
     */
    public function repositoriesOf(KeyPermit $permit, Option $words = new None()): Option
    {
        foreach ($this->serviceOf($permit) as $service) {
            return $this->reads->get(ProviderRead::Listing, $permit)->map(
                static fn (array $listed): array => self::named(
                    array_map(ListedRepositoryData::from(...), array_values($listed)),
                    $service,
                    $words,
                ),
            );
        }

        return new Some([]);
    }

    /**
     * Whether the account may read more repositories than are listed; not before they are read.
     */
    public function isCutOff(KeyPermit $permit): bool
    {
        return $this->serviceOf($permit)->isDefined()
            && $this->reads->get(ProviderRead::Listing, $permit)
                ->filter(static fn (array $listed): bool => count($listed) >= RepositoryListReader::COUNT_LIMIT)
                ->isDefined();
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
     * The listed repositories whose names hold the words.
     *
     * @param  list<ListedRepositoryData>  $listed
     * @param  RepositoryListReader  $service
     * @param  Option<string>  $words
     * @return list<AccountRepositoryData>
     */
    private static function named(array $listed, RepositoryListReader $service, Option $words = new None()): array
    {
        $named = array_filter($listed, self::nameHolds(?, $words));

        return array_values(array_map(AccountRepositoryData::listed(?, $service->icon()), $named));
    }

    /**
     * Whether a repository's full name holds the words, in any case; every repository for no words.
     *
     * @param  ListedRepositoryData  $repository
     * @param  Option<string>  $words
     * @return bool
     */
    private static function nameHolds(ListedRepositoryData $repository, Option $words = new None()): bool
    {
        $name = mb_strtolower($repository->fullName);

        return $words->map(mb_strtolower(...))->map(str_contains($name, ?))->getOrElse(true);
    }
}
