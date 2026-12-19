<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Engine\Options\None;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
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
    public function __invoke(): RedirectResponse
    {
        $emptySource = implode([]);

        $data = CreateScriptData::from([
            'name' => __('scripts.new_script.untitled'),
            'source' => $emptySource,
        ]);

        $script = $this->commands->dispatch(new CreateScriptCommand(None::create(), $data));

        $address = route('scripts.show', $script->id);

        return $this->responder->redirectWithNotice($address, $script->actionNotice());
    }
}
