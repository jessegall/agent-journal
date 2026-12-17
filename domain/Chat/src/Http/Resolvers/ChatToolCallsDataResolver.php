<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Enums\ToolType;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatActivityReader;
use Override;

/**
 * Reads the calls of one type of tool that the agents of the chat the address names made.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatToolCallsDataResolver implements PageResolver
{
    /**
     * @param  ChatRequest  $request
     * @param  ChatActivityReader  $activity
     * @param  list<ToolType>  $types  the types of tool whose calls the chat shows
     */
    public function __construct(
        private ChatRequest $request,
        private ChatActivityReader $activity,
        private array $types,
    ) {}

    /**
     * The calls of the tools of the types the chat's agents made, the newest first.
     *
     * @return list<ChatActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->activity->callsOf($this->request->runSubject(), $this->types);
    }
}
