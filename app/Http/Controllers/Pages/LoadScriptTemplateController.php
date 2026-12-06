<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\LoadScriptTemplateRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\ProfileKey;
use App\Scripts\Commands\LoadScriptTemplate\LoadScriptTemplateCommand;
use Illuminate\Http\RedirectResponse;

final readonly class LoadScriptTemplateController
{
    #[DispatchesCommand(LoadScriptTemplateCommand::class)]
    public function __invoke(
        string $profile,
        LoadScriptTemplateRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $key = ProfileKey::fromString($profile);
        $input = $request->toData();
        $draft = $commands->run(new LoadScriptTemplateCommand($key, $input))->get();

        return $responses->backWithAndNotice('editedDraft', $draft, 'Template loaded into the working copy.');
    }
}
