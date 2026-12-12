<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Http\Data\ScrolledLinesData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;

/**
 * One page of the messages of the inbox the page shows.
 *
 * @implements PageResolver<ScrolledLinesData>
 */
final readonly class InboxMessagesDataResolver implements PageResolver
{
    public function __construct(
        private InboxRequest $request,
        private ActorNameReader $names,
    ) {}

    /**
     * The page of messages the visit asks for, the newest when it names none, each with its author's name.
     */
    public function resolve(): ScrolledLinesData
    {
        $inbox = $this->request->record();
        $memberIds = $inbox->memberActorIds();
        $authorNames = $this->names->namesOf($memberIds);

        return $this->request->record()->toScrolledMessages($authorNames);
    }
}
