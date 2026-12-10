<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Documents\Commands\SaveDocumentDraft\SaveDocumentDraftCommand;
use Domain\Documents\Http\Requests\DraftPageRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the editor's title, abstract and body as one action, and returns to the editor.
 *
 * @deprecated
 */
final readonly class SaveDraftPageController
{
    #[DispatchesCommand(SaveDocumentDraftCommand::class)]
    public function __invoke(DraftPageRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $edit = $request->toData();
        $commands->run(new SaveDocumentDraftCommand($request->target(), $edit->title, $edit->abstract, $edit->body));

        return $responses->back();
    }
}
