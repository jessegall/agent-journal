<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Resolvers;

use App\Engine\Actors\ActorNames;
use App\Http\Data\ScrolledLinesData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Inboxes\Http\Requests\InboxRequest;
use Domain\Inboxes\InboxesStore;

/**
 * One page of the messages of the inbox the page shows.
 *
 * @implements PageResolver<ScrolledLinesData>
 */
final readonly class InboxMessagesDataResolver implements PageResolver
{
    public function __construct(
        private InboxRequest $request,
        private InboxesStore $inboxes,
        private ActorNames $names,
    ) {}

    /**
     * The page of messages the visit asks for, the newest when it names none, each with its author's name.
     */
    public function resolve(): ScrolledLinesData
    {
        $memberIds = $this->inboxes->memberIdsOf($this->request->recordId());
        $authorNames = $this->names->namesOf($memberIds);

        return $this->request->record()->toScrolledMessages($authorNames);
    }
}
