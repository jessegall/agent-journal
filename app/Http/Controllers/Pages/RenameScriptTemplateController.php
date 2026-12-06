<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\RenameScriptTemplateRequest;
use App\Http\Responses\PageActionResponses;
use App\Scripts\Commands\RenameScriptTemplate\RenameScriptTemplateCommand;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;
use Illuminate\Http\RedirectResponse;

final readonly class RenameScriptTemplateController
{
    #[DispatchesCommand(RenameScriptTemplateCommand::class)]
    public function __invoke(
        string $template,
        RenameScriptTemplateRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $identity = new RecordIdentity(ScriptTemplate::linkType(), $template);
        $commands->run(new RenameScriptTemplateCommand($identity, $request->name()));

        return $responses->backWithNotice('Template renamed.');
    }
}
