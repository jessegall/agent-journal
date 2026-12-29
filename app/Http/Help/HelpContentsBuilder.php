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
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Data\Reading\ReadingSectionData;
use App\Http\Enums\HelpArea;
use App\Mcp\ToolGroup;
use App\Mcp\ToolGroupCollector;
use Laravel\Mcp\Server\Tool;

/**
 * Makes the contents beside a page of the help: its three parts, and what the open one holds.
 */
final readonly class HelpContentsBuilder
{
    public function __construct(private HelpLibrary $library, private ToolGroupCollector $tools) {}

    /**
     * The subjects, each folding its pages open; one with a single page is a link to it.
     */
    public function ofSubjects(): ReadingContentsData
    {
        $subjects = $this->library->subjects();
        $chapters = array_map($this->chapterUnderHeading(...), array_keys($subjects), $subjects);

        return ReadingContentsData::ofChapters($chapters, $this->sectionsBeside(HelpArea::Subjects));
    }

    /**
     * The page that opens the guide, then its chapters, all open.
     */
    public function ofGuide(): ReadingContentsData
    {
        $guide = $this->library->guide();

        $opening = ReadingChapterData::from([
            'label' => $guide->opening->title,
            'href' => HelpAddress::of($guide->opening),
        ]);

        $chapters = array_map(self::chapterOfGuide(...), $guide->chapters);

        return ReadingContentsData::from([
            'chapters' => [$opening, ...$chapters],
            'sections' => $this->sectionsBeside(HelpArea::Guide),
        ]);
    }

    /**
     * Every group of tools with how many it holds; the open one names its tools.
     *
     * @param  Option<ToolGroup>  $open
     * @return ReadingContentsData
     */
    public function ofTools(Option $open = new None()): ReadingContentsData
    {
        $chapters = array_map(self::chapterOfTools(?, $open), $this->tools->groups());

        return ReadingContentsData::from([
            'chapters' => $chapters,
            'sections' => $this->sectionsBeside(HelpArea::Tools),
            'overview' => ReadingChapterData::from([
                'label' => __('core.http.help.contents.all_tools'),
                'href' => route('help.tools'),
                'count' => $this->tools->count(),
            ]),
            'chaptersLabel' => __('core.http.help.contents.domains'),
            'hasNames' => true,
        ]);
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
     * @param  HelpArea  $open
     * @return list<ReadingSectionData>
     */
    private function sectionsBeside(HelpArea $open): array
    {
        $sections = [];

        foreach (HelpArea::cases() as $area) {
            $href = $this->addressOf($area);

            $sections[] = ReadingSectionData::from([
                'label' => $area->label(),
                'href' => $href,
                'icon' => $area->icon(),
                'isCurrent' => $area === $open,
            ]);
        }

        return $sections;
    }

    /**
     * Where a part of the help opens.
     */
    private function addressOf(HelpArea $area): string
    {
        return match ($area) {
            HelpArea::Subjects => $this->addressOfSubjects(),
            HelpArea::Guide => route(HelpAddress::GUIDE_ROUTE, HelpGuide::OPENING),
            HelpArea::Tools => route('help.tools'),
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
            return ReadingChapterData::from([
                'label' => $subject->title,
                'href' => HelpAddress::of($subject->pages[0]),
            ]);
        }

        return ReadingChapterData::from([
            'label' => $subject->title,
            'pages' => array_map(self::linkTo(...), $subject->pages),
        ]);
    }

    /**
     * The chapter of the subject, with its heading when it is the first under it.
     *
     * @param  int  $place
     * @param  HelpSubject  $subject
     * @return ReadingChapterData
     */
    private function chapterUnderHeading(int $place, HelpSubject $subject): ReadingChapterData
    {
        $chapter = self::chapterOfSubject($subject);

        $before = Option::fromValue($this->library->subjects()[$place - 1] ?? null)
            ->flatMap(static fn (HelpSubject $previous): Option => $previous->heading);

        foreach ($subject->heading as $heading) {
            if ($before->filter(static fn (string $name): bool => $name === $heading)->isEmpty()) {
                return $chapter->under($heading);
            }
        }

        return $chapter;
    }

    /**
     * The chapter of the guide with its pages.
     */
    private static function chapterOfGuide(HelpChapter $chapter): ReadingChapterData
    {
        return ReadingChapterData::from([
            'label' => $chapter->title,
            'pages' => array_map(self::linkTo(...), $chapter->pages),
            'isOpen' => true,
        ]);
    }

    /**
     * The group of tools with how many it holds, and its tools when it is the open one.
     *
     * @param  ToolGroup  $group
     * @param  Option<ToolGroup>  $open
     * @return ReadingChapterData
     */
    private static function chapterOfTools(ToolGroup $group, Option $open = new None()): ReadingChapterData
    {
        $isOpen = $open->map($group->equals(...))->getOrElse(false);
        $tools = $isOpen ? $group->tools : [];
        $pages = array_map(self::linkToTool(...), $tools);

        return ReadingChapterData::from([
            'label' => $group->title,
            'pages' => $pages,
            'href' => self::addressOfGroup($group),
            'count' => count($group->tools),
        ]);
    }

    /**
     * The link to the page about the tool, by its name.
     */
    private static function linkToTool(Tool $tool): ReadingLinkData
    {
        return ReadingLinkData::from([
            'label' => $tool->name(),
            'href' => route('help.tools.show', $tool->name()),
        ]);
    }

    /**
     * The link to the page, by its title.
     */
    public static function linkTo(HelpPage $page): ReadingLinkData
    {
        return ReadingLinkData::from([
            'label' => $page->title,
            'href' => HelpAddress::of($page),
        ]);
    }
}
