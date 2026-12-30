<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainFolder;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Extensions\ExtensionTableName;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Options\Option;
use App\Http\Data\ExtensionAddsData;
use Illuminate\Support\Str;

/**
 * Reads what a version of an extension adds, sort by sort.
 */
final readonly class ExtensionAddsReader
{
    /**
     * How many names a sort shows before the others fold away.
     */
    private const int SHOWN_LIMIT = 8;

    /**
     * Each type of addition that the version has any of.
     *
     * @param  ExtensionFacts  $facts
     * @return list<ExtensionAddsData>
     */
    public function addsOf(ExtensionFacts $facts): array
    {
        $rows = [];

        foreach ($this->namesBySort($facts) as $sort => $names) {
            $name = __("core.pages.settings.extensions.sorts.{$sort}");

            $what = implode(', ', array_slice($names, 0, self::SHOWN_LIMIT));
            $folded = array_slice($names, self::SHOWN_LIMIT);
            $moreLabel = trans_choice('core.pages.settings.extensions.adds_more', count($folded));
            $fewerLabel = __('core.pages.settings.extensions.adds_fewer');

            $rows[] = ExtensionAddsData::from([
                'name' => $name,
                'what' => $what,
                'count' => count($names),
                'folded' => $folded,
                'moreLabel' => $moreLabel,
                'fewerLabel' => $fewerLabel,
            ]);
        }

        return $rows;
    }

    /**
     * The counts in one line, such as "3 menu rows, 6 pages".
     */
    public function summaryOf(ExtensionFacts $facts): string
    {
        $counts = [];

        foreach ($this->namesBySort($facts) as $sort => $names) {
            $counts[] = trans_choice("core.pages.settings.extensions.counts.{$sort}", count($names));
        }

        return implode(', ', $counts);
    }

    /**
     * The words for what it adds by their sort, without the sorts it has none of.
     *
     * @param  ExtensionFacts  $facts
     * @return array<string, list<string>>
     */
    private function namesBySort(ExtensionFacts $facts): array
    {
        $pages = array_values(array_filter($facts->pages, self::isPage(...)));

        $domains = count($facts->domains) > 1 ? $facts->domains : [];

        return array_filter([
            'domains' => array_map(
                static fn (string $domain): string => Str::headline(basename(DomainFolder::of($domain))),
                $domains,
            ),
            'menu_rows' => array_map(static fn (ExtensionMenuRowData $row): string => $row->label, $facts->navigation),
            'pages' => array_map(
                static fn (string $page): string => $facts->pageTitles[$page] ?? self::pageNameOf($page),
                $pages,
            ),
            'tools' => self::toolNamesOf($facts->tools),
            'tables' => self::tableNamesOf($facts),
            'every_page' => array_map(
                static fn (string $path): string => self::sentenceOf(pathinfo($path, PATHINFO_FILENAME)),
                $facts->everyPage,
            ),
            'switches_off' => array_map(
                static fn (string $domain): string => Str::headline(Str::beforeLast(class_basename($domain), 'Domain')),
                $facts->disables,
            ),
        ]);
    }

    /**
     * Whether the registered page is a page of its own rather than a card.
     */
    private static function isPage(string $page): bool
    {
        return ! str_ends_with($page, 'Card');
    }

    /**
     * Words for a page from the name of its class, such as "New goal" for GoalNewPage.
     */
    private static function pageNameOf(string $page): string
    {
        $words = explode(' ', Str::snake(Str::beforeLast(class_basename($page), 'Page'), ' '));
        $last = (string) array_pop($words);
        $thing = implode(' ', $words);

        if (Option::fromValue($thing)->isEmpty()) {
            return Str::ucfirst($last);
        }

        return Str::ucfirst(match ($last) {
            'index' => $thing,
            'show' => Str::singular($thing),
            'new', 'create' => __('core.pages.settings.extensions.page_names.new', ['thing' => Str::singular($thing)]),
            'edit' => __('core.pages.settings.extensions.page_names.edit', ['thing' => Str::singular($thing)]),
            default => "{$thing} {$last}",
        });
    }

    /**
     * Words for tools named after their subject and action, such as "Assign roles" for roles_assign.
     *
     * @param  list<string>  $tools
     * @return list<string>
     */
    private static function toolNamesOf(array $tools): array
    {
        $parts = array_map(static fn (string $tool): array => explode('_', $tool), $tools);
        $firsts = array_unique(array_column($parts, 0));
        $isPrefixed = count($firsts) === 1 && array_all($parts, self::hasMoreThanTwo(...));
        $names = [];

        foreach ($parts as $words) {
            $own = self::ownWords($isPrefixed, $words);
            $verb = (string) array_pop($own);

            $names[] = self::sentenceOf(trim("{$verb} ".implode(' ', $own)));
        }

        return $names;
    }

    /**
     * The tables without the beginning they all share; one table alone goes without the key of its extension.
     *
     * @param  ExtensionFacts  $facts
     * @return list<string>
     */
    private static function tableNamesOf(ExtensionFacts $facts): array
    {
        $tables = self::tablesWithoutSequencesOf($facts);
        $parts = array_map(static fn (string $table): array => explode('_', $table), $tables);
        $shared = self::sharedParts($parts, $facts, $tables);

        return array_map(static fn (array $words): string => self::nameAfter($words, $shared), $parts);
    }

    /**
     * The name the words make after those every table shares; all of them for a name with no more words than that.
     *
     * @param  list<string>  $words
     * @param  int  $shared
     * @return string
     */
    private static function nameAfter(array $words, int $shared): string
    {
        $start = $shared < count($words) ? $shared : 0;

        return implode(' ', array_slice($words, $start));
    }

    /**
     * The tables, without the sequences an installed version lists beside them, such as goals_id_seq beside goals.
     *
     * @param  ExtensionFacts  $facts
     * @return list<string>
     */
    private static function tablesWithoutSequencesOf(ExtensionFacts $facts): array
    {
        return array_values(array_filter($facts->tables, static fn (string $name): bool => ! self::isSequenceOf($name, $facts)));
    }

    /**
     * How many words every table begins with, leaving each at least one.
     *
     * @param  list<list<string>>  $parts
     * @return int
     */
    private static function sharedPartsOf(array $parts): int
    {
        $most = min(PHP_INT_MAX, ...array_map(count(...), $parts)) - 1;
        $shared = 0;

        while ($shared < $most && count(array_unique(array_column($parts, $shared))) === 1) {
            $shared++;
        }

        return $shared;
    }

    /**
     * How many words of the only table are the key of its extension.
     *
     * @param  ExtensionFacts  $facts
     * @param  list<string>  $tables
     * @return int
     */
    private static function keyPartsOf(ExtensionFacts $facts, array $tables): int
    {
        $name = $facts->package->flatMap(ExtensionName::of(?));
        $prefix = $name->map(static fn (ExtensionName $found): string => ExtensionTableName::prefixOf($found->key));

        $isOwn = $prefix->filter(self::isPrefixOfFirst(?, $tables));

        return $isOwn->map(static fn (string $found): int => count(explode('_', $found)))->getOrElse(0);
    }

    /**
     * Whether the first of the tables starts with the prefix.
     *
     * @param  string  $prefix
     * @param  list<string>  $tables
     * @return bool
     */
    private static function isPrefixOfFirst(string $prefix, array $tables): bool
    {
        return $tables !== [] && str_starts_with($tables[0], "{$prefix}_");
    }

    /**
     * A name of code as words, with a capital at the start only.
     */
    private static function sentenceOf(string $name): string
    {
        return Str::ucfirst(Str::lower(Str::headline($name)));
    }

    /**
     * The words without the prefix.
     *
     * @param  bool  $isPrefixed
     * @param  list<string>  $words
     * @return list<string>
     */
    private static function ownWords(bool $isPrefixed, array $words): array
    {
        if (! $isPrefixed) {
            return $words;
        }

        return array_slice($words, 1);
    }

    /**
     * The parts the tables share.
     *
     * @param  list<list<string>>  $parts
     * @param  ExtensionFacts  $facts
     * @param  list<string>  $tables
     * @return int
     */
    private static function sharedParts(array $parts, ExtensionFacts $facts, array $tables): int
    {
        if (count($parts) > 1) {
            return self::sharedPartsOf($parts);
        }

        return self::keyPartsOf($facts, $tables);
    }

    /**
     * Whether the name is the sequence of one of the tables.
     */
    private static function isSequenceOf(string $name, ExtensionFacts $facts): bool
    {
        if (! str_ends_with($name, '_seq')) {
            return false;
        }

        return array_any($facts->tables, static fn (string $table): bool => str_starts_with($name, "{$table}_"));
    }

    /**
     * Whether there are more than two words.
     *
     * @param  list<string>  $words
     * @return bool
     */
    private static function hasMoreThanTwo(array $words): bool
    {
        return count($words) > 2;
    }
}
