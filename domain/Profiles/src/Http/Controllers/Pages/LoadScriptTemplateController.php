<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\LoadScriptTemplate\LoadScriptTemplateCommand;
use Domain\Profiles\Http\Requests\Scripts\LoadScriptTemplateRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class LoadScriptTemplateController
{
    #[DispatchesCommand(LoadScriptTemplateCommand::class)]
    public function __invoke(
        string $profile,
        LoadScriptTemplateRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $key = StartProfileKey::fromString($profile);
        $input = $request->toData();
        $draft = $commands->run(new LoadScriptTemplateCommand($key, $input))->get();

        return $responses->backWithAndNotice('editedDraft', $draft, 'Template loaded into the working copy.');
    }
}
