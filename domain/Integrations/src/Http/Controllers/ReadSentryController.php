<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Options\None;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Requests\ReadSentryRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Support\SentryReader;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Reads the Sentry at the address someone gave.
 */
final readonly class ReadSentryController
{
    public function __construct(
        private SentryReader $sentries,
        private ServiceDraftCache $drafts,
        private PageActionResponder $responses,
    ) {}

    /**
     * Keeps what was read and goes on to signing in.
     */
    public function __invoke(ReadSentryRequest $request): RedirectResponse
    {
        $draft = ServiceDraftData::ofReading($this->sentries->read($request->address()), new None());

        $this->drafts->keep($draft);

        return $this->responses->backWithDialog(ServiceStep::firstOf($draft));
    }
}
