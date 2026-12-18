<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Http\Requests\ToggleChatReactionRequest;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Uri;

final readonly class ToggleChatReactionController
{
    public function __construct(
        private Redirector $redirect,
        private UrlGenerator $urls,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Gives the message the viewer's reaction or takes it back, and goes back to the page of the chat the message is on.
     */
    public function __invoke(ToggleChatReactionRequest $request): RedirectResponse
    {
        $this->inboxes->toggleReaction($request->inboxId(), $request->messageId(), $request->reaction());

        $message = $this->inboxes->messageOf($request->inboxId(), $request->messageId());
        $position = ChronologicalPosition::at($message->createdAt, $message->id);
        $cursor = ChatEntryCursor::around($position);
        $address = Uri::of($this->urls->previous())->withQuery([ChatEntryListData::PAGE_NAME => $cursor]);

        return $this->redirect->to($address->value());
    }
}
