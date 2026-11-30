<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Contracts\AskReader;
use App\Http\Pages\AskInbox\Show as AskPageData;
use App\Http\Requests\AskPageRequest;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

/**
 * One ask's own page, where a notification leads: it shows the ask beside the asks list and answers nothing.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private AskReader $asks,
        private AskInboxShow $layout,
    ) {}

    public function build(SurfaceContext $context): AskPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(AskPageRequest::class, $visit);
        $shown = $this->layout->of($this->asks->inbox(), $this->asks->detail($input->ask()));

        return AskPageData::build()->shown($shown)->finish();
    }
}
