<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Sessions\DriverRunStore;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatSubject;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * Reads the activity panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatActivityDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private DriverRunStore $runs) {}

    /**
     * The tools the chat's agents asked to use, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        $calls = $this->runs->toolCallsOf(ChatSubject::PREFIX, $inboxId);

        return array_values(ChatActivityData::collect($calls));
    }
}
