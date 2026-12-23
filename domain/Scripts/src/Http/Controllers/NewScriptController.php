<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Requests\ScriptNewRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates an untitled, empty script and opens it in the editor, with the panels every script has beside it.
 */
final readonly class NewScriptController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Creates the script and opens it.
     */
    public function __invoke(ScriptNewRequest $request): RedirectResponse
    {
        $data = CreateScriptData::new(__('scripts.new_script.untitled'), source: '');

        $script = $this->commands->dispatch(new CreateScriptCommand(None::create(), $data));

        $address = route('scripts.show', $script->id);

        return $this->responder->redirectWithNotice($address, $script->actionNotice());
    }
}
