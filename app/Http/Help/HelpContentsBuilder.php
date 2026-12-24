<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpChapter;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Data\Reading\ReadingSectionData;
use App\Http\Enums\HelpPart;
use App\Mcp\ToolCatalog;
use App\Mcp\ToolGroup;
use Laravel\Mcp\Server\Tool;

/**
 * Makes the contents beside a page of the help: its three parts, and what the open one holds.
 */
final readonly class HelpContentsBuilder
{
    public function __construct(private HelpLibrary $library, private ToolCatalog $tools) {}

    /**
     * The subjects, each folding its pages open; one with a single page is a link to it.
     */
    public function ofSubjects(): ReadingContentsData
    {
        $chapters = array_map(self::chapterOfSubject(...), $this->library->subjects());

        return ReadingContentsData::ofChapters($chapters, $this->sectionsBeside(HelpPart::Subjects));
    }

    /**
     * The page that opens the guide, then its chapters, all open.
     */
    public function ofGuide(): ReadingContentsData
    {
        $guide = $this->library->guide();
        $opening = new ReadingChapterData($guide->opening->title, href: new Some(HelpAddress::of($guide->opening)));
        $chapters = array_map(self::chapterOfGuide(...), $guide->chapters);

        return new ReadingContentsData([$opening, ...$chapters], $this->sectionsBeside(HelpPart::Guide));
    }

    /**
     * Every group of tools with how many it holds; the open one names its tools.
     *
     * @param  Option<ToolGroup>  $open
     * @return ReadingContentsData
     */
    public function ofTools(Option $open = new None()): ReadingContentsData
    {
        $openKey = $open->map(static fn (ToolGroup $group): string => $group->key)->getOrElse('');

        return new ReadingContentsData(
            array_map(self::chapterOfTools(?, $openKey), $this->tools->groups()),
            $this->sectionsBeside(HelpPart::Tools),
            new Some(new ReadingChapterData(
                __('core.http.help.contents.all_tools'),
                href: new Some(route('help.tools')),
                count: new Some($this->tools->count()),
            )),
            new Some(__('core.http.help.contents.domains')),
            hasNames: true,
        );
    }

    /**
     * The address of the tools of a group in the list of all tools.
     */
    public static function addressOfGroup(ToolGroup $group): string
    {
        return route('help.tools')."#{$group->key}";
    }

    /**
     * The three parts of the help, each with the address of its first page.
     *
     * @param  HelpPart  $open
     * @return list<ReadingSectionData>
     */
    private function sectionsBeside(HelpPart $open): array
    {
        $sections = [];

        foreach (HelpPart::cases() as $part) {
            $sections[] = new ReadingSectionData($part->label(), $this->addressOf($part), $part->icon(), $part === $open);
        }

        return $sections;
    }

    /**
     * Where a part of the help opens.
     */
    private function addressOf(HelpPart $part): string
    {
        return match ($part) {
            HelpPart::Subjects => $this->addressOfSubjects(),
            HelpPart::Guide => route(HelpAddress::GUIDE_ROUTE, HelpGuide::OPENING),
            HelpPart::Tools => route('help.tools'),
        };
    }

    /**
     * The first page about the first subject; the help itself while there is no subject.
     */
    private function addressOfSubjects(): string
    {
        return Option::fromValue(array_first($this->library->subjects()))
            ->map(static fn (HelpSubject $subject): string => HelpAddress::of($subject->pages[0]))
            ->getOrElse(route('help'));
    }

    /**
     * The subject with its pages, or as a link to its only one.
     */
    private static function chapterOfSubject(HelpSubject $subject): ReadingChapterData
    {
        if (count($subject->pages) === 1) {
            return new ReadingChapterData($subject->title, href: new Some(HelpAddress::of($subject->pages[0])));
        }

        return new ReadingChapterData($subject->title, array_map(self::linkTo(...), $subject->pages));
    }

    /**
     * The chapter of the guide with its pages.
     */
    private static function chapterOfGuide(HelpChapter $chapter): ReadingChapterData
    {
        return new ReadingChapterData($chapter->title, array_map(self::linkTo(...), $chapter->pages), isOpen: true);
    }

    /**
     * The group of tools with how many it holds, and its tools when it is the open one.
     */
    private static function chapterOfTools(ToolGroup $group, string $openKey): ReadingChapterData
    {
        $links = array_map(
            static fn (Tool $tool): ReadingLinkData => new ReadingLinkData(
                $tool->name(),
                route('help.tools.show', $tool->name()),
            ),
            $group->key === $openKey ? $group->tools : [],
        );

        return new ReadingChapterData(
            $group->title,
            $links,
            new Some(self::addressOfGroup($group)),
            new Some(count($group->tools)),
        );
    }

    /**
     * The link to the page, by its title.
     */
    private static function linkTo(HelpPage $page): ReadingLinkData
    {
        return new ReadingLinkData($page->title, HelpAddress::of($page));
    }
}
