<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\EditScriptDraftRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use App\Profiles\Data\ProfileKey;
use Illuminate\Http\RedirectResponse;

final readonly class EditDraftPageController
{
    #[Dispatches(EditScriptDraftCommand::class)]
    public function __invoke(
        string $profile,
        EditScriptDraftRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $key = ProfileKey::fromString($profile);
        $draft = $commands->run(new EditScriptDraftCommand($key, $request->toData()));

        return $responses->backWith('editedDraft', $draft);
    }
}
