<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\CreateScriptRevision\CreateScriptRevisionCommand;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Saves a script's working copy as its next revision and goes back, saying so; a working copy that does not compile is
 * refused under the editor.
 */
final readonly class CreateScriptRevisionController
{
    private const string SAVED = 'Script saved.';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Saves the revision and goes back.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new CreateScriptRevisionCommand($request->recordId()));

        return $this->responder->backWithNotice(self::SAVED);
    }
}
