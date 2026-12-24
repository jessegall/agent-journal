<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Requests\ReadServiceRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Illuminate\Http\RedirectResponse;

/**
 * Reads a service for its review, without saving anything.
 */
final readonly class ReadServiceController
{
    public function __construct(
        private ServiceReader $services,
        private ServiceDraftCache $drafts,
        private PageActionResponder $responses,
    ) {}

    /**
     * Keeps what was read and goes on to signing in, or straight to the review of a service without a sign-in. Reading one
     * anew names the account of the one it replaces.
     */
    public function __invoke(ReadServiceRequest $request, IntegrationSource $source): RedirectResponse
    {
        $reading = $this->readingOf($request, $source);
        $draft = ServiceDraftData::ofReading($reading, $request->replacedService());

        $this->drafts->keep($draft);

        return $this->responses->backWithDialog(ServiceStep::firstOf($draft));
    }

    /**
     * What the service at the given address, or in the given spec, offers.
     */
    private function readingOf(ReadServiceRequest $request, IntegrationSource $source): ServiceReadingData
    {
        $given = $request->given();

        if ($source->is(IntegrationSource::Mcp)) {
            return $this->services->readServer($given);
        }

        return $this->services->readSpecification($given, $request->address());
    }
}
