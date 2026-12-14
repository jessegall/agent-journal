<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Http\Requests\ScriptStoreValueRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Clears one shared value, for every script that names it, and goes back to the Store panel.
 */
final readonly class ClearSharedStoreValueController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Clears the shared value.
     */
    public function __invoke(ScriptStoreValueRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new DeleteScriptStoreValueCommand($request->recordId()));

        return $this->responder->backWithNotice(__('scripts.controllers.clear_shared_value.done'));
    }
}
