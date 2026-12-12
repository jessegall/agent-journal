<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Http\Requests\CreateDocumentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the document the page's creation form describes, and goes back to the page.
 */
final readonly class CreateDocumentController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the document and goes back with a notice.
     */
    public function __invoke(CreateDocumentRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new CreateDocumentCommand($authenticatedActorId, $request->document()));

        return $this->responder->backWithNotice('Document created.');
    }
}
