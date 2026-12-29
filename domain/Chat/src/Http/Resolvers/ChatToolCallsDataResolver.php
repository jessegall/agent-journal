<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ShownToolCallReader;
use Domain\Chat\Support\ToolLabelReader;
use Override;

/**
 * Reads the calls of one type of tool that the agents of the chat the address names made.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatToolCallsDataResolver implements PageResolver, PlacedResolver
{
    /**
     * @param  ChatRequest  $request
     * @param  DriverRunStore  $runs
     * @param  ToolLabelReader  $labels
     * @param  list<ToolType>  $types  the types of tool whose calls the chat shows
     */
    public function __construct(
        private ChatRequest $request,
        private DriverRunStore $runs,
        private ToolLabelReader $labels,
        private array $types,
        private CurrentActor $current,
        private ShownToolCallReader $shown,
    ) {}

    /**
     * The calls of the tools of the types the chat's agents made, the newest first.
     *
     * @return list<ChatActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        $calls = $this->runs->toolCallsOf(DriverRunFilters::bySubjects($this->request->runSubject()), $this->types);

        return array_map($this->activityOf(...), $this->shown->shownTo($this->current->actor(), $calls));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * The call as a line of activity.
     */
    private function activityOf(DriverRunToolCall $call): ChatActivityData
    {
        $label = $this->labels->labelOf($call->toolName());

        return ChatActivityData::ofToolCall($call, $label);
    }
}
