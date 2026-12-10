<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\Commands\RenameScriptTemplate\RenameScriptTemplateCommand;
use Domain\Scripts\Http\Requests\Scripts\RenameScriptTemplateRequest;
use Domain\Scripts\Models\ScriptTemplate;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RenameScriptTemplateController
{
    #[DispatchesCommand(RenameScriptTemplateCommand::class)]
    public function __invoke(
        string $template,
        RenameScriptTemplateRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $identity = new RecordIdentity(ScriptTemplate::linkType(), $template);
        $commands->run(new RenameScriptTemplateCommand($identity, $request->name()));

        return $responses->backWithNotice('Template renamed.');
    }
}
