<?php

declare(strict_types=1);

namespace Domain\TestExtension\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Contracts\AgentReadAccess;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Resources\WorkMessageResource;
use Domain\Core\Agents\WorkMessageFilters;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[ToolUse(ToolType::Read)]
#[Name('test_notes_read_messages')]
#[Description('test_extension.tools.read_messages.description')]
final class ReadMessagesTool extends JournalTool
{
    /**
     * The most messages one call reads, over all the agents.
     */
    private const int MOST_MESSAGES = 50;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agents' => $schema->array()
                ->items($schema->string())
                ->description(__('test_extension.tools.read_messages.agents'))
                ->required(),
        ];
    }

    /**
     * What each message between the agents and those that started them asked and answered, one line each.
     */
    public function handle(
        Request $request,
        CurrentActor $current,
        AgentReadAccess $access,
        AgentsApi $agents,
    ): Response {
        $readableIds = $access->readableIds($current->actor(), $this->agentIdsOf($request));
        $filters = WorkMessageFilters::withChildren(...$readableIds)->withReplyFacts()->last(self::MOST_MESSAGES);
        $messages = $agents->findWorkMessages($filters);

        if ($messages->isEmpty()) {
            return Response::text(__('test_extension.tools.read_messages.nothing'));
        }

        return Response::text($messages->map(self::lineOf(...))->implode("\n"));
    }

    /**
     * The agents the call names, at most twenty.
     *
     * @param  Request  $request
     * @return list<string>
     */
    private function agentIdsOf(Request $request): array
    {
        $request->validate(['agents' => ['array', 'max:20']]);

        $given = $request->array('agents');
        $texts = array_filter($given, is_string(...));

        return array_values($texts);
    }

    /**
     * The line of one message.
     */
    private static function lineOf(WorkMessageResource $message): string
    {
        $parameters = [
            'agent' => $message->agentId,
            'answered' => $message->repliesToMessageId()->getOrElse('-'),
        ];

        if ($message->requestsAnswer()) {
            return __('test_extension.tools.read_messages.asked', $parameters);
        }

        return __('test_extension.tools.read_messages.said', $parameters);
    }
}
