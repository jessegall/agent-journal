<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpFind;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSearch;
use App\Engine\Help\HelpSubject;
use App\Engine\Help\WordStartMatcher;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingHitData;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Enums\HelpArea;
use App\Http\Support\SafeMarkdown;
use App\Mcp\ToolCatalogue;
use App\Mcp\ToolGroup;
use Laravel\Mcp\Server\Tool;

/**
 * Finds the words somebody types in the help, in a group for each of its parts.
 */
final readonly class HelpHitReader
{
    /**
     * The level of the headings a page is divided by.
     */
    private const int HEADING_LEVEL = 2;

    public function __construct(
        private HelpSearch $search,
        private HelpLibrary $library,
        private ToolCatalogue $tools,
    ) {}

    /**
     * What holds the words in each part of the help, the best first.
     *
     * @param  string  $words
     * @return list<ReadingHitGroupData>
     */
    public function groupsWith(string $words): array
    {
        $matcher = WordStartMatcher::of($words);
        $ofSubjects = $this->hitsOf($this->search->inSubjects($words), $matcher);
        $ofGuide = $this->hitsOf($this->search->inGuide($words), $matcher);

        return [
            new ReadingHitGroupData(HelpArea::Subjects->label(), $ofSubjects),
            new ReadingHitGroupData(HelpArea::Guide->label(), $ofGuide),
            new ReadingHitGroupData(HelpArea::Tools->label(), $this->toolsWith($matcher)),
        ];
    }

    /**
     * The parts of pages that were found, as hits.
     *
     * @param  list<HelpFind>  $found
     * @param  WordStartMatcher  $matcher
     * @return list<ReadingHitData>
     */
    private function hitsOf(array $found, WordStartMatcher $matcher): array
    {
        return array_map(fn (HelpFind $find): ReadingHitData => $this->hitOf($find, $matcher), $found);
    }

    /**
     * The hit of one part of a page: a heading under the title of its page, or the page under its subject.
     */
    private function hitOf(HelpFind $find, WordStartMatcher $matcher): ReadingHitData
    {
        $page = $find->page;
        $text = SafeMarkdown::plainTextOf($find->section->prose());
        $title = $find->section->heading->map(SafeMarkdown::plainTextOf(...))->getOrElse($page->title);
        $href = HelpAddress::of($page).self::fragmentOf($find);

        return new ReadingHitData($title, $href, self::excerptOf($text, $matcher), $this->ownerOf($find));
    }

    /**
     * What the hit stands under: the page for a heading in it, or the subject for the page itself.
     *
     * @param  HelpFind  $find
     * @return Option<string>
     */
    private function ownerOf(HelpFind $find): Option
    {
        if ($find->section->heading->isDefined()) {
            return new Some($find->page->title);
        }

        return $this->subjectOf($find->page);
    }

    /**
     * The name of the subject the page is about; none for a page of the guide.
     *
     * @param  HelpPage  $page
     * @return Option<string>
     */
    private function subjectOf(HelpPage $page): Option
    {
        return $this->library->subjectOf($page->subject)
            ->map(static fn (HelpSubject $subject): string => $subject->title);
    }

    /**
     * Where the part starts on its page; blank for the text above the first heading.
     */
    private static function fragmentOf(HelpFind $find): string
    {
        $headings = array_filter(SafeMarkdown::outlineOf($find->page->text), self::isDividing(...));

        return Option::fromValue(array_values($headings)[$find->section->number - 1] ?? null)
            ->map(static fn (OutlineEntryData $heading): string => "#{$heading->anchor}")
            ->getOrElse('');
    }

    /**
     * Whether the heading divides its page.
     */
    private static function isDividing(OutlineEntryData $entry): bool
    {
        return $entry->level === self::HEADING_LEVEL;
    }

    /**
     * The tools whose name or description holds the words, those named by them first, each under its group.
     *
     * @param  WordStartMatcher  $matcher
     * @return list<ReadingHitData>
     */
    private function toolsWith(WordStartMatcher $matcher): array
    {
        $named = [];
        $described = [];

        foreach ($this->tools->groups() as $group) {
            foreach ($group->tools as $tool) {
                if ($matcher->matches($tool->name())) {
                    $named[] = self::hitOfTool($tool, $group, $matcher);
                } elseif ($matcher->matches($tool->description())) {
                    $described[] = self::hitOfTool($tool, $group, $matcher);
                }
            }
        }

        return [...$named, ...$described];
    }

    /**
     * The hit of a tool, with what it does.
     */
    private static function hitOfTool(Tool $tool, ToolGroup $group, WordStartMatcher $matcher): ReadingHitData
    {
        $href = route('help.tools.show', $tool->name());
        $excerpt = self::excerptOf($tool->description(), $matcher);

        return new ReadingHitData(
            $tool->name(),
            $href,
            $excerpt,
            new Some($group->title),
            isName: true,
        );
    }

    /**
     * The piece of the text around the words; none for a part without a text.
     *
     * @param  string  $text
     * @param  WordStartMatcher  $matcher
     * @return Option<string>
     */
    private static function excerptOf(string $text, WordStartMatcher $matcher): Option
    {
        return Option::fromValue($text)->map($matcher->excerptOf(...));
    }
}
