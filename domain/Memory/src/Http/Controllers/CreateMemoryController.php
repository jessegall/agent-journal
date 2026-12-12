<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Http\Requests\CreateMemoryRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the memory the page's creation form describes, and goes back to the page.
 */
final readonly class CreateMemoryController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the memory and goes back with a notice.
     */
    public function __invoke(CreateMemoryRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new CreateMemoryCommand($authenticatedActorId, $request->memory()));

        return $this->responder->backWithNotice('Memory created.');
    }
}
