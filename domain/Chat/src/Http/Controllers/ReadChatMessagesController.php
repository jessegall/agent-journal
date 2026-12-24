<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\ReadChatMessagesRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Http\Response;

/**
 * Takes the messages that were on the viewer's screen as read.
 */
final readonly class ReadChatMessagesController
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * Reads those of the messages the viewer had not read, and answers with no content.
     */
    public function __invoke(ReadChatMessagesRequest $request): Response
    {
        $viewer = $this->current->actor();
        $filters = MessageFilters::inInbox($request->recordId())->only($request->messageIds())->unreadBy($viewer);
        $versions = $this->inboxes->findMessages($filters, new MessageHeaders())->pluck('version', 'id')->all();

        $this->inboxes->read($request->recordId(), $versions);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
