<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Requests\ScriptCreateRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Save of a new script: creates it and goes to its editor.
 */
final readonly class CreateScriptController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Creates the script from its name and text and opens it.
     */
    public function __invoke(ScriptCreateRequest $request): RedirectResponse
    {
        $data = CreateScriptData::validateAndCreate($request->only(['name', 'source']));
        $binding = Option::fromValue($request->string('binding')->toString());
        $script = $this->commands->dispatch(new CreateScriptCommand($binding, $data));
        $address = route('scripts.show', $script->id);

        return $this->responder->redirectWithNotice($address, $script->actionNotice());
    }
}
