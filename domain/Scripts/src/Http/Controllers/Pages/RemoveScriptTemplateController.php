<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Support\Data\RecordIdentity;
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
