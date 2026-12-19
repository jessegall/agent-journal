<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\RenameChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Gives a chat another name.
 */
final readonly class RenameChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Renames the chat and goes back with a notice.
     */
    public function __invoke(RenameChatRequest $request): RedirectResponse
    {
        $this->inboxes->rename($request->inboxId(), $request->label());

        return $this->responder->backWithNotice(__('chat.controllers.rename_chat.invoke.back_with_notice'));
    }
}
