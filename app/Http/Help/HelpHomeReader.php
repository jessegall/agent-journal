<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Help\HelpFrontData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Enums\HelpArea;
use App\Http\Help\Contracts\HelpFrontExtension;
use App\Mcp\ToolGroupCollector;

/**
 * Reads what stands on the first page of the help.
 */
final readonly class HelpHomeReader
{
    public function __construct(
        private HelpLibrary $library,
        private ToolGroupCollector $tools,
        private HelpFronts $helpFronts,
    ) {}

    /**
     * The first pages the extensions fill, each with its subjects; none leaves the journal's own.
     *
     * @return list<HelpFrontData>
     */
    public function fronts(): array
    {
        return array_map($this->frontOf(...), $this->helpFronts->all());
    }

    /**
     * The link from a front to the help of the journal; none without a front.
     *
     * @return Option<ReadingLinkData>
     */
    public function journalLink(): Option
    {
        if (! $this->helpFronts->exist()) {
            return new None();
        }

        return new Some(ReadingLinkData::from([
            'label' => __('core.http.help.journal'),
            'href' => route('help.journal'),
        ]));
    }

    /**
     * The subjects of the first page: none when extensions fill it.
     *
     * @return list<ReadingLinkData>
     */
    public function openingSubjects(): array
    {
        if ($this->helpFronts->exist()) {
            return [];
        }

        return $this->subjects();
    }

    /**
     * The guide and the tools on the first page: none when extensions fill it.
     *
     * @return list<ReadingLinkData>
     */
    public function openingAreas(): array
    {
        if ($this->helpFronts->exist()) {
            return [];
        }

        return $this->areas();
    }

    /**
     * Every subject no front holds, as a link to its first page.
     *
     * @return list<ReadingLinkData>
     */
    public function subjects(): array
    {
        $behind = array_filter($this->library->subjects(), $this->isBehind(...));

        return array_values(array_map(self::linkTo(...), $behind));
    }

    /**
     * The guide with how many pages it has, and the tools with how many there are.
     *
     * @return list<ReadingLinkData>
     */
    public function areas(): array
    {
        $pages = count($this->library->guide()->pages());
        $tools = $this->tools->count();

        return [
            ReadingLinkData::from([
                'label' => HelpArea::Guide->label(),
                'href' => route(HelpAddress::GUIDE_ROUTE, HelpGuide::OPENING),
                'icon' => HelpArea::Guide->icon(),
                'note' => trans_choice('core.http.help.page_count', $pages),
            ]),
            ReadingLinkData::from([
                'label' => HelpArea::Tools->label(),
                'href' => route('help.tools'),
                'icon' => HelpArea::Tools->icon(),
                'note' => trans_choice('core.http.help.tool_count', $tools),
            ]),
        ];
    }

    /**
     * The front as the page shows it.
     */
    private function frontOf(HelpFrontExtension $front): HelpFrontData
    {
        $subjects = [];

        foreach ($front->subjects() as $key) {
            foreach ($this->library->subjectOf($key) as $subject) {
                $subjects[] = self::linkTo($subject);
            }
        }

        return HelpFrontData::from([
            'title' => $front->title(),
            'line' => $front->line(),
            'subjects' => $subjects,
        ]);
    }

    /**
     * Whether the subject stands behind the first page, on that of the journal.
     */
    private function isBehind(HelpSubject $subject): bool
    {
        return ! $this->helpFronts->holds($subject);
    }

    /**
     * The link to the first page about the subject.
     */
    private static function linkTo(HelpSubject $subject): ReadingLinkData
    {
        $href = HelpAddress::of($subject->pages[0]);

        return ReadingLinkData::from([
            'label' => $subject->title,
            'href' => $href,
            'icon' => $subject->icon,
        ]);
    }
}
