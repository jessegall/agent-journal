<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Integrations\Http\Requests\CreateRepositoryImportRequest;
use Domain\Integrations\IntegrationsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Clone a repository action of an integration account's reader.
 */
final readonly class CreateRepositoryImportController
{
    public function __construct(
        private IntegrationsStore $integrations,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Starts cloning the repository into a new project and goes back to the page, saying it started.
     */
    public function __invoke(CreateRepositoryImportRequest $request): RedirectResponse
    {
        $import = $this->integrations->createImport($this->current->actor(), $request->recordId(), $request->import());

        return $this->responder->backWithNotice($import->startedNotice());
    }
}
