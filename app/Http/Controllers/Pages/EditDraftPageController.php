<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\EditScriptDraftRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use App\Profiles\ProfileKey;
use Illuminate\Http\RedirectResponse;

final readonly class EditDraftPageController
{
    #[DispatchesCommand(EditScriptDraftCommand::class)]
    public function __invoke(
        string $profile,
        EditScriptDraftRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $key = ProfileKey::fromString($profile);
        $draft = $commands->run(new EditScriptDraftCommand($key, $request->toData()))->get();

        return $responses->backWith('editedDraft', $draft);
    }
}
