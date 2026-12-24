<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Enums\HelpPart;
use App\Mcp\ToolCatalog;

/**
 * Reads what stands on the first page of the help.
 */
final readonly class HelpHomeReader
{
    public function __construct(private HelpLibrary $library, private ToolCatalog $tools) {}

    /**
     * Every subject as a link to its first page.
     *
     * @return list<ReadingLinkData>
     */
    public function subjects(): array
    {
        return array_map(
            static fn (HelpSubject $subject): ReadingLinkData => new ReadingLinkData(
                $subject->title,
                HelpAddress::of($subject->pages[0]),
                new Some($subject->icon),
            ),
            $this->library->subjects(),
        );
    }

    /**
     * The guide with how many pages it has, and the tools with how many there are.
     *
     * @return list<ReadingLinkData>
     */
    public function parts(): array
    {
        $pages = count($this->library->guide()->pages());
        $tools = $this->tools->count();

        return [
            new ReadingLinkData(
                HelpPart::Guide->label(),
                route(HelpAddress::GUIDE_ROUTE, HelpGuide::OPENING),
                new Some(HelpPart::Guide->icon()),
                new Some(trans_choice('core.http.help.page_count', $pages)),
            ),
            new ReadingLinkData(
                HelpPart::Tools->label(),
                route('help.tools'),
                new Some(HelpPart::Tools->icon()),
                new Some(trans_choice('core.http.help.tool_count', $tools)),
            ),
        ];
    }
}
