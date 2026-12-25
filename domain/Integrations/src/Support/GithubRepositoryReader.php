<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Dto\KeyPermit;
use Illuminate\Cache\CacheManager;

/**
 * Lists the repositories an account of GitHub reads, for the pickers. The list is kept a minute, so typing in the search
 * of a picker requests it once.
 */
final readonly class GithubRepositoryReader
{
    /**
     * How long a list is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 60;

    public function __construct(
        private GithubClient $github,
        private IntegrationSecretReader $credentials,
        private CacheManager $cache,
    ) {}

    /**
     * The repositories of the account, most recently updated first, whose names hold the words; refused when GitHub does
     * not list them.
     *
     * @param  KeyPermit  $permit
     * @param  Option<string>  $words
     * @return list<GithubRepositoryData>
     */
    public function repositoriesOf(KeyPermit $permit, Option $words = new None()): array
    {
        $named = array_filter($this->listOf($permit), self::nameHolds(?, $words));

        return array_values(GithubRepositoryData::collect($named));
    }

    /**
     * Whether the account may read more repositories than are listed.
     */
    public function isCutOff(KeyPermit $permit): bool
    {
        return count($this->listOf($permit)) >= GithubClient::REPOSITORY_COUNT_LIMIT;
    }

    /**
     * The repositories of the account, read again once a minute has passed.
     *
     * @param  KeyPermit  $permit
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    private function listOf(KeyPermit $permit): array
    {
        $reference = $permit->referenceFor($this->github->host());

        return $this->cache->remember(
            "github-repositories:{$reference}",
            self::KEPT_SECONDS_LIMIT,
            fn (): array => $this->requestListOf($permit),
        );
    }

    /**
     * The repositories as GitHub lists them now.
     *
     * @param  KeyPermit  $permit
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    private function requestListOf(KeyPermit $permit): array
    {
        $token = $this->credentials->open($permit, $this->github->host());

        return $this->github->repositoriesOf($token);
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
