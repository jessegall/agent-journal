<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\SaveDocumentDraft\SaveDocumentDraftCommand;
use Domain\Documents\Http\Requests\DraftPageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Saves the editor's title, abstract and body as one action, and returns to the editor.
 */
final readonly class SaveDraftPageController
{
    #[Dispatches(SaveDocumentDraftCommand::class)]
    public function __invoke(DraftPageRequest $request, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $edit = $request->toData();
        $commands->run(new SaveDocumentDraftCommand($request->target(), $edit->title, $edit->abstract, $edit->body));

        return $redirect->back(303);
    }
}
