<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentFileData;
use Domain\Chat\Data\SubagentReaderData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the subagent open in the panel beside a chat, with what it did.
 *
 * @implements PageResolver<ChatSubagentData>
 */
final readonly class ChatSubagentDataResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private ToolLabelReader $labels,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSubagentData
    {
        $agent = $this->request->record();
        $progress = $this->agents->subagentProgressOf([$agent->id])[$agent->id] ?? throw new NotFoundHttpException();
        $activity = $this->agents->subagentActivityOf($agent->id);
        $changedFiles = new Collection($activity->fileChanges)->groupBy('path')->values()->all();

        return ChatSubagentData::from([
            'reader' => SubagentReaderData::ofSubagent($agent, $progress),
            'work' => $progress->work,
            'files' => SubagentFileData::collect($changedFiles),
            'activity' => array_map($this->activityOf(...), $activity->toolCalls),
            'agentHref' => route('agents.show', $agent->id),
        ]);
    }

    /**
     * The call as a line of activity.
     */
    private function activityOf(DriverRunToolCall $call): ChatActivityData
    {
        return ChatActivityData::ofToolCall($call, $this->labels->labelOf($call->toolName()));
    }
}
