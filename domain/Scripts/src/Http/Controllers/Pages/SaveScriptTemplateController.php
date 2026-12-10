<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Http\Requests\Scripts\SaveScriptTemplateRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SaveScriptTemplateController
{
    #[DispatchesCommand(SaveScriptTemplateCommand::class)]
    public function __invoke(
        SaveScriptTemplateRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $input = $request->toData();

        $commands->run(new SaveScriptTemplateCommand(
            name: $input->name,
            description: $input->description,
            source: $input->scriptSource(),
        ));

        return $responses->backWithNotice('Template saved.');
    }
}
