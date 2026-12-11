<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Inboxes\Http\Requests\CreateMessageRequest;
use Domain\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Write a message action of an inbox's reader.
 */
final readonly class CreateMessageController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Writes the message to the inbox and goes back to the page, saying it is sent.
     */
    public function __invoke(CreateMessageRequest $request): RedirectResponse
    {
        $message = $this->inboxes->createMessage($this->current->actor(), $request->recordId(), $request->message());

        return $this->responder->backWithNotice($message->sentNotice());
    }
}
