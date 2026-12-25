<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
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
        $plain = strtr((string) preg_replace('/"[^"]*"/', '""', $words), [
            '(' => ' ',
            ')' => ' ',
        ]);

        if (preg_match(self::WIDENING, $plain) === 1) {
            return new None();
        }

        $repositories = [];

        foreach (preg_split('/\s+/', $plain, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (stripos($word, self::REPOSITORY) === false) {
                continue;
            }

            $address = stripos($word, self::REPOSITORY) === 0
                ? RepositoryAddress::on(IntegrationManifestData::GIT_HOST, substr($word, strlen(self::REPOSITORY)))
                : new None();

            if ($address->isEmpty()) {
                return new None();
            }

            $repositories[] = $address->get();
        }

        if ($repositories !== []) {
            return new Some($repositories);
        }

        return new None();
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

        foreach ($found->items ?? [] as $item) {
            $address = mb_strtolower((string) ($item->repository_url ?? ''));

            throw_unless(in_array($address, $addresses, true), IntegrationAccountRefused::recordsNotListed());
        }
    }

    /**
     * The results without how many there are when none of them is given, as the count then says what nobody checked.
     */
    public static function withoutUncheckedCount(stdClass $found): stdClass
    {
        $shown = clone $found;

        if (($shown->items ?? []) === []) {
            unset($shown->total_count);
        }

        return $shown;
    }
}
