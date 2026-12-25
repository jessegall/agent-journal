<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Enums\HelpArea;
use App\Mcp\ToolGroupCollector;

/**
 * Reads what stands on the first page of the help.
 */
final readonly class HelpHomeReader
{
    public function __construct(private HelpLibrary $library, private ToolGroupCollector $tools) {}

    /**
     * Every subject as a link to its first page.
     *
     * @return list<ReadingLinkData>
     */
    public function subjects(): array
    {
        return array_map(self::linkTo(...), $this->library->subjects());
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
            new ReadingLinkData(
                HelpArea::Guide->label(),
                route(HelpAddress::GUIDE_ROUTE, HelpGuide::OPENING),
                new Some(HelpArea::Guide->icon()),
                new Some(trans_choice('core.http.help.page_count', $pages)),
            ),
            new ReadingLinkData(
                HelpArea::Tools->label(),
                route('help.tools'),
                new Some(HelpArea::Tools->icon()),
                new Some(trans_choice('core.http.help.tool_count', $tools)),
            ),
        ];
    }

    /**
     * The link to the first page about the subject.
     */
    private static function linkTo(HelpSubject $subject): ReadingLinkData
    {
        $href = HelpAddress::of($subject->pages[0]);

        return new ReadingLinkData($subject->title, $href, new Some($subject->icon));
    }
}
