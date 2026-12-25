<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Help\WordStartMatcher;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Texts\TextSection;
use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingHitData;
use App\Http\Dto\SearchedPage;

/**
 * Finds words in pages that are read: every typed word has to be the start of a word in the same part of a page.
 */
final readonly class ReadingHitReader
{
    /**
     * The level of the headings a page is divided by.
     */
    private const int HEADING_LEVEL = 2;

    /**
     * The parts of the pages that hold the words, those named by them first.
     *
     * @param  list<SearchedPage>  $pages
     * @param  WordStartMatcher  $matcher
     * @return list<ReadingHitData>
     */
    public function hitsIn(array $pages, WordStartMatcher $matcher): array
    {
        $named = [];
        $others = [];

        foreach ($pages as $page) {
            foreach (TextSection::allIn($page->text) as $section) {
                $name = $section->heading->getOrElse($page->title);

                if ($matcher->matches($name)) {
                    $named[] = self::hitOf($page, $section, $matcher);
                } elseif ($matcher->matches("{$name}\n{$section->words()}")) {
                    $others[] = self::hitOf($page, $section, $matcher);
                }
            }
        }

        return [...$named, ...$others];
    }

    /**
     * The hit of one part of a page: a heading under the title of its page, or the page under what it belongs to.
     */
    private static function hitOf(SearchedPage $page, TextSection $section, WordStartMatcher $matcher): ReadingHitData
    {
        $text = SafeMarkdown::plainTextOf($section->prose());
        $title = $section->heading->map(SafeMarkdown::plainTextOf(...))->getOrElse($page->title);
        $href = implode([$page->href, ...self::fragmentOf($page, $section)]);

        return ReadingHitData::from([
            'title' => $title,
            'href' => $href,
            'excerpt' => $matcher->excerptIn($text),
            'owner' => $section->heading->isDefined() ? new Some($page->title) : $page->owner,
        ]);
    }

    /**
     * Where the part starts on its page; none for the text above the first heading.
     *
     * @param  SearchedPage  $page
     * @param  TextSection  $section
     * @return Option<string>
     */
    private static function fragmentOf(SearchedPage $page, TextSection $section): Option
    {
        $headings = array_filter(SafeMarkdown::outlineOf($page->text), self::isDividing(...));

        return Option::fromArraysValue(array_values($headings), $section->number - 1)
            ->map(static fn (OutlineEntryData $heading): string => "#{$heading->anchor}");
    }

    /**
     * Whether the heading divides its page.
     */
    private static function isDividing(OutlineEntryData $entry): bool
    {
        return $entry->level === self::HEADING_LEVEL;
    }
}
