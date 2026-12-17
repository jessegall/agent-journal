<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Mcp\ToolLabelReader;
use Domain\Chat\Data\ChatActivityData;

/**
 * Reads the tools the agents of a chat used, as the panels beside the chat list them.
 */
final readonly class ChatActivityReader
{
    public function __construct(private DriverRunStore $runs, private ToolLabelReader $labels) {}

    /**
     * The calls of tools of the types in the turns about the subject, the newest first.
     *
     * @param  string  $subject
     * @param  list<ToolType>  $types
     * @return list<ChatActivityData>
     */
    public function callsOf(string $subject, array $types): array
    {
        $calls = $this->runs->toolCallsOfTypes($subject, $types);

        return array_map($this->activityOf(...), $calls);
    }

    /**
     * The call as a line of activity.
     */
    private function activityOf(DriverRunToolCall $call): ChatActivityData
    {
        $label = $this->labels->labelOf($call->request->toolName->get());

        return ChatActivityData::ofToolCall($call, $label);
    }
}
