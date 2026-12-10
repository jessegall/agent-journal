<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Commands\RemoveScriptTemplate\RemoveScriptTemplateCommand;
use Domain\Scripts\Models\ScriptTemplate;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RemoveScriptTemplateController
{
    #[DispatchesCommand(RemoveScriptTemplateCommand::class)]
    public function __invoke(
        string $template,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $identity = new RecordIdentity(ScriptTemplate::linkType(), $template);
        $commands->run(new RemoveScriptTemplateCommand($identity));

        return $responses->backWithNotice('Template removed.');
    }
}
