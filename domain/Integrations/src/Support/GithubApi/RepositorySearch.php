<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Support\Arr;
use stdClass;

/**
 * Reads which repositories a search at GitHub is held to.
 */
final class RepositorySearch
{
    /**
     * The words that name a repository to search in.
     */
    private const string REPOSITORY = 'repo:';

    /**
     * A search every reader takes apart in the same way: words with a plain space or a bracket between them, each without a
     * quote or whole between two of them, such as label:"good first issue".
     */
    private const string CERTAIN = '/^(?>[ ()]+|(?>[\w-]+:)?"[^"\\\\\p{C}]*"(?=[ ()]|$)|[^"\\\\()\p{C}\p{Z}]+(?=[ ()]|$))+$/Du';

    /**
     * What widens a search again, or turns words of it around. A name behind a comma can be read as one of its own.
     */
    private const string WIDENING = '/(?:^|\s)(?:OR|NOT|-?(?:org|user|owner|enterprise):\S*|-repo:\S*|\S*,[\w-]+:\S*)(?=\s|$)/i';

    /**
     * The repositories the search is held to; none for one that finds more than those, or that is not certain.
     *
     * @param  string  $words
     * @return Option<non-empty-list<RepositoryAddress>>
     */
    public static function repositoriesIn(string $words): Option
    {
        if (preg_match(self::CERTAIN, $words) !== 1) {
            return new None();
        }

        // Brackets only group words that all count, as nothing here can join two groups in another way.
        $withoutTexts = (string) preg_replace('/"[^"]*"/', '""', $words);

        $plain = strtr($withoutTexts, [
            '(' => ' ',
            ')' => ' ',
        ]);

        if (preg_match(self::WIDENING, $plain) === 1) {
            return new None();
        }

        $named = array_filter(explode(' ', $plain), static fn (string $word): bool => stripos(
            $word,
            self::REPOSITORY,
        ) !== false);

        $repositories = [];

        foreach ($named as $word) {
            $repositories = [...$repositories, ...self::repositoryIn($word)];
        }

        if ($repositories === [] || count($repositories) !== count($named)) {
            return new None();
        }

        return new Some($repositories);
    }

    /**
     * The repository a word names; none for a word that says something else too.
     *
     * @param  string  $word
     * @return Option<RepositoryAddress>
     */
    private static function repositoryIn(string $word): Option
    {
        if (stripos($word, self::REPOSITORY) !== 0) {
            return new None();
        }

        return RepositoryAddress::on(IntegrationManifestData::GIT_HOST, substr($word, strlen(self::REPOSITORY)));
    }

    /**
     * Refuses the results of a search when one of them stands in no repository of these, or does not say where it stands.
     *
     * @param  list<RepositoryAddress>  $repositories
     * @param  stdClass  $found
     *
     * @throws IntegrationAccountRefused
     */
    public static function assertStandIn(array $repositories, stdClass $found): void
    {
        $addresses = array_map(
            static fn (RepositoryAddress $one): string => "https://api.github.com/repos/{$one->fullName()}",
            $repositories,
        );

        foreach (Arr::wrap($found->items ?? null) as $item) {
            $isListed = Option::fromValue($item->repository_url ?? null)
                ->map(mb_strtolower(...))
                ->filter(in_array(?, $addresses, true))
                ->isDefined();

            throw_unless($isListed, IntegrationAccountRefused::recordsNotListed());
        }
    }

    /**
     * The results without how many there are when none of them is given, as the count then says what nobody checked.
     */
    public static function withoutUncheckedCount(stdClass $found): stdClass
    {
        $shown = clone $found;

        if (Arr::wrap($shown->items ?? null) === []) {
            unset($shown->total_count);
        }

        return $shown;
    }
}
