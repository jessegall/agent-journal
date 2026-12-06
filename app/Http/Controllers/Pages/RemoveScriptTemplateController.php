<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Scripts\Commands\RemoveScriptTemplate\RemoveScriptTemplateCommand;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;
use Illuminate\Http\RedirectResponse;

final readonly class RemoveScriptTemplateController
{
    #[DispatchesCommand(RemoveScriptTemplateCommand::class)]
    public function __invoke(
        string $template,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $identity = new RecordIdentity(ScriptTemplate::linkType(), $template);
        $commands->run(new RemoveScriptTemplateCommand($identity));

        return $responses->backWithNotice('Template removed.');
    }
}
