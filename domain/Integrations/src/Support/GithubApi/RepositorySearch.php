<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;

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
     * What widens a search again, or turns words of it around.
     */
    private const string WIDENING = '/(?:^|\s)(?:OR|NOT|-?(?:org|user|owner|enterprise):\S*|-repo:\S*)(?=\s|$)/i';

    /**
     * The repositories the search is held to; none for one that finds more than those, or that is not certain.
     *
     * @param  string  $words
     * @return Option<non-empty-list<RepositoryAddress>>
     */
    public static function repositoriesIn(string $words): Option
    {
        if (str_contains($words, '\\') || substr_count($words, '"') % 2 === 1) {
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
}
