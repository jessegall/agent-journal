<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\None;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchSource;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Enums\SearchMatching;
use App\Engine\Search\SearchHit;
use Illuminate\Support\Str;
use Override;

/**
 * Lets an agent find the help pages with its search, each under the id help_read reads it by.
 */
final readonly class HelpSearchSource implements SearchSource
{
    public const string TYPE = 'help';

    private const string TITLE = 'title';

    private const string TEXT = 'text';

    public function __construct(private HelpLibrary $library) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return self::TYPE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attributes(): array
    {
        return [self::TITLE, self::TEXT];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(SearchQuery $query): array
    {
        $matcher = WordStartMatcher::of($query->words);
        $hits = [];

        foreach ($this->library->pages() as $page) {
            $matches = self::matchesIn($page, $matcher, $this->matchersOf($query), $query);

            if ($matches !== []) {
                $record = new RecordReference(self::TYPE, $page->id());
                $hit = new SearchHit($record, $page->title, HelpAddress::of($page));

                $hits[] = $hit->withMatches($matches, self::TITLE);
            }

            if (count($hits) >= $query->limit) {
                break;
            }
        }

        return $hits;
    }

    /**
     * The lines of the page that hold the words, in the attribute the query names or in both; none for a page it leaves
     * out.
     *
     * @param  HelpPage  $page
     * @param  WordStartMatcher  $matcher
     * @param  list<WordStartMatcher>  $matchers  a line holds the words when one of these matches it
     * @param  SearchQuery  $query
     * @return list<SearchMatch>
     */
    private static function matchesIn(
        HelpPage $page,
        WordStartMatcher $matcher,
        array $matchers,
        SearchQuery $query,
    ): array {
        if (! self::isSearched($page, $query)) {
            return [];
        }

        $matches = [];

        if (self::isRequested(self::TITLE, $query) && self::isHeld($page->title, $matchers)) {
            $matches[] = new SearchMatch(self::TITLE, 1, $page->title, new None());
        }

        if (! self::isRequested(self::TEXT, $query)) {
            return $matches;
        }

        foreach (explode("\n", $page->text) as $index => $line) {
            if (! self::isHeld($line, $matchers)) {
                continue;
            }

            $shown = Str::squish($line);

            $matches[] = new SearchMatch(self::TEXT, $index + 1, $matcher->excerptOf($shown), new None());
        }

        return $matches;
    }

    /**
     * The matchers of which one has to match a line: one for each word when any of them will do, else one for all.
     *
     * @param  SearchQuery  $query
     * @return list<WordStartMatcher>
     */
    private function matchersOf(SearchQuery $query): array
    {
        $words = $query->matching->is(SearchMatching::Any) ? $query->terms()->sought() : [$query->words];

        return array_map(WordStartMatcher::of(...), $words);
    }

    /**
     * Whether one of the matchers matches the text.
     *
     * @param  string  $text
     * @param  list<WordStartMatcher>  $matchers
     * @return bool
     */
    private static function isHeld(string $text, array $matchers): bool
    {
        return array_any($matchers, static fn (WordStartMatcher $matcher): bool => $matcher->matches($text));
    }

    /**
     * Whether the query looks in the attribute: in both, or only in the one it names.
     */
    private static function isRequested(string $attribute, SearchQuery $query): bool
    {
        return $query->attribute->getOrElse($attribute) === $attribute;
    }

    /**
     * Whether the query looks in the page: in every page, or only in the one it names.
     */
    private static function isSearched(HelpPage $page, SearchQuery $query): bool
    {
        return $query->recordId->getOrElse($page->id()) === $page->id();
    }
}
