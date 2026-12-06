<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\SaveScriptTemplateRequest;
use App\Http\Responses\PageActionResponder;
use App\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Illuminate\Http\RedirectResponse;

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
