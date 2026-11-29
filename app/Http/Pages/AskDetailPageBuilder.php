<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Asks\Contracts\AskReader;
use App\Http\Pages\AskInbox\AskInboxShow;
use App\Http\Pages\AskInbox\AskPageData;
use App\Http\Requests\AskPageRequest;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

/**
 * One ask's own page, where a notification leads: it shows the ask beside the asks list and answers nothing.
 */
final readonly class AskDetailPageBuilder implements PageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private AskReader $asks,
        private AskInboxShow $layout,
    ) {}

    public function build(Request $visit): AskPageData
    {
        $input = $this->requests->forVisit(AskPageRequest::class, $visit);
        $shown = $this->layout->of($this->asks->inbox(), $this->asks->detail($input->ask()));

        return AskPageData::build()->shown($shown)->finish();
    }
}
