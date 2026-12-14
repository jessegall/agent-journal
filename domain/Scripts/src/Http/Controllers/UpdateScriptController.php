<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Http\Requests\UpdateScriptRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Edit action of a script's reader; a script that does not read refuses the save.
 */
final readonly class UpdateScriptController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Saves the script as the request asks and goes back to the page, saying it is saved unless only the typed
     * text was kept.
     */
    public function __invoke(UpdateScriptRequest $request): RedirectResponse
    {
        $updated = $this->commands->dispatch(new UpdateScriptCommand($request->recordId(), $request->baseSource(), $request->update()));

        if ($request->isOnlyWorkingCopy()) {
            return $this->responder->back();
        }

        return $this->responder->backWithNotice($updated->actionNotice());
    }
}
