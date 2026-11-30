<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Web\Creation\SurfaceContext;

use App\Http\Pages\Terminals\Show as TerminalPageData;
use App\Http\Pages\Terminals\TerminalsShow;
use App\Http\Requests\Agents\TerminalFrameRequest;
use App\Reads\PageFormRequests;
use App\Terminals\Data\TerminalWindowData;
use App\Web\Creation\Contracts\ContextPageBuilder;

/**
 * An agent's terminal page: only the agent; the page's terminal controller opens, renews, reads and closes its read
 * interest through the terminal's JSON actions.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(private PageFormRequests $requests, private TerminalsShow $layout) {}

    public function build(SurfaceContext $context): TerminalPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(TerminalFrameRequest::class, $visit);

        $terminal = TerminalWindowData::build()->agentId($input->agentId())->finish();

        return TerminalPageData::build()->shown($this->layout->of($terminal))->finish();
    }
}
