<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Language\ScriptFormatter;
use Illuminate\Http\RedirectResponse;

/**
 * The Format action of a script's editor: keeps the typed text put in the order of a script.
 */
final readonly class FormatScriptController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Formats the typed text and keeps it as the working copy.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $text = ScriptFormatter::format($request->string('workingCopy')->toString());
        $data = UpdateScriptData::from(['workingCopy' => $text]);

        $this->commands->dispatch(new UpdateScriptCommand($request->recordId(), $data));

        return $this->responder->back();
    }
}
