<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Save of a new script: creates it and goes to its editor.
 */
final readonly class CreateScriptController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Creates the script from its name and text and opens it.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = CreateScriptData::from($request->only(['name', 'source']));
        $binding = Option::fromValue($request->string('binding')->toString())->filter(static fn (string $text): bool => Option::fromText($text)->isDefined());
        $script = $this->commands->dispatch(new CreateScriptCommand($binding, $data));
        $address = route('scripts.show', $script->id);

        return $this->responder->redirectWithNotice($address, $script->actionNotice());
    }
}
