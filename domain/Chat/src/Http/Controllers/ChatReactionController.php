<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Domains\ChronologicalPosition;
use Closure;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Http\Requests\ChatMessageAddReactionRequest;
use Domain\Chat\Http\Requests\ChatMessageRemoveReactionRequest;
use Domain\Chat\Http\Requests\ChatReactionRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Uri;

final readonly class ChatReactionController
{
    public function __construct(
        private Redirector $redirect,
        private UrlGenerator $urls,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Gives the message the viewer's reaction, and goes back to the page of the chat the message is on.
     */
    public function add(ChatMessageAddReactionRequest $request): RedirectResponse
    {
        return $this->changeReaction($request, $this->inboxes->addReaction(...));
    }

    /**
     * Takes the viewer's reaction from the message, and goes back to the page of the chat the message is on.
     */
    public function remove(ChatMessageRemoveReactionRequest $request): RedirectResponse
    {
        return $this->changeReaction($request, $this->inboxes->removeReaction(...));
    }

    /**
     * Makes the change, and goes back to the chat at the entries around the message.
     *
     * @param  ChatReactionRequest  $request
     * @param  Closure(string, string, Reaction): MessageHeader  $change
     * @return RedirectResponse
     */
    private function changeReaction(ChatReactionRequest $request, Closure $change): RedirectResponse
    {
        $message = $change($request->inboxId(), $request->messageId(), $request->reaction());
        $cursor = ChatEntryCursor::around(ChronologicalPosition::at($message->createdAt, $message->id));
        $address = Uri::of($this->urls->previous())->withQuery([ChatEntryListData::PAGE_NAME => $cursor]);

        return $this->redirect->to($address->value());
    }
}
