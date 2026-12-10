<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Http\Requests\Scripts\EditScriptDraftRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class EditDraftPageController
{
    #[DispatchesCommand(EditScriptDraftCommand::class)]
    public function __invoke(
        string $profile,
        EditScriptDraftRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $key = StartProfileKey::fromString($profile);
        $draft = $commands->run(new EditScriptDraftCommand($key, $request->toData()))->get();

        return $responses->backWith('editedDraft', $draft);
    }
}
