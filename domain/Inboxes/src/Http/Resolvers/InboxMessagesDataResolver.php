<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Resolvers;

use App\Http\Data\ScrolledLinesData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Inboxes\Http\Requests\InboxRequest;

/**
 * One page of the messages of the inbox the page shows.
 *
 * @implements PageResolver<ScrolledLinesData>
 */
final readonly class InboxMessagesDataResolver implements PageResolver
{
    public function __construct(private InboxRequest $request) {}

    /**
     * The page of messages the visit asks for, the newest when it names none.
     */
    public function resolve(): ScrolledLinesData
    {
        return $this->request->record()->toScrolledMessages();
    }
}
