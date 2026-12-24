<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\GithubRepositoryData;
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
     * @param  string  $reference  where the token of the account is kept
     * @param  string  $secretOwner  who the token was stored for
     * @param  Option<string>  $words
     * @return list<GithubRepositoryData>
     */
    public function repositoriesOf(string $reference, string $secretOwner, Option $words = new None()): array
    {
        $named = array_filter($this->listOf($reference, $secretOwner), self::nameHolds(?, $words));

        return array_values(GithubRepositoryData::collect($named));
    }

    /**
     * Whether the account may read more repositories than are listed.
     */
    public function isCutOff(string $reference, string $secretOwner): bool
    {
        return count($this->listOf($reference, $secretOwner)) >= GithubClient::REPOSITORY_COUNT_LIMIT;
    }

    /**
     * The repositories of the account, read again once a minute has passed.
     *
     * @param  string  $reference
     * @param  string  $secretOwner
     * @return list<array{full_name: string, private: bool, updated_at: string}>
     */
    private function listOf(string $reference, string $secretOwner): array
    {
        return $this->cache->remember(
            "github-repositories:{$reference}",
            self::KEPT_SECONDS_LIMIT,
            fn (): array => $this->requestListOf($reference, $secretOwner),
        );
    }

    /**
     * The repositories as GitHub lists them now.
     *
     * @param  string  $reference
     * @param  string  $secretOwner
     * @return list<array{full_name: string, private: bool, updated_at: string}>
     */
    private function requestListOf(string $reference, string $secretOwner): array
    {
        $token = $this->credentials->open($reference, $secretOwner);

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
