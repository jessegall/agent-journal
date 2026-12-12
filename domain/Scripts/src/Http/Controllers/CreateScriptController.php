<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Http\Requests\CreateScriptRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the script the page's creation form describes, and goes back to the page.
 */
final readonly class CreateScriptController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the script and goes back with a notice.
     */
    public function __invoke(CreateScriptRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new CreateScriptCommand($authenticatedActorId, $request->script()));

        return $this->responder->backWithNotice('Script created.');
    }
}
