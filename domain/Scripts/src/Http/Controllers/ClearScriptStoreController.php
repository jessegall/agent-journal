<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Clears the values the script keeps for itself and for each actor, and goes back to its Store panel.
 */
final readonly class ClearScriptStoreController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Clears the store of the script.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new DeleteScriptStoreValuesCommand($request->recordId()));

        return $this->responder->backWithNotice(__('scripts.controllers.clear_store.done'));
    }
}
