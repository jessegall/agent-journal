<?php

declare(strict_types=1);

namespace Domain\TestExtension\Mcp\Tools;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;
use Domain\Chat\Contracts\AgentWorkReader;
use Domain\Chat\Data\StartedAgentActivityData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[ToolUse(ToolType::Read)]
#[Name('test_notes_read_agent')]
#[Description('test_extension.tools.read_agent.description')]
final class ReadAgentTool extends JournalTool
{
    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('test_extension.tools.read_agent.agent'))->required(),
        ];
    }

    /**
     * What the agent did, one line each.
     */
    public function handle(Request $request, AgentWorkReader $work): Response
    {
        $request->validate([
            'agent' => ['exists:agents,id'],
        ]);

        $lines = array_map(
            static fn (StartedAgentActivityData $line): string => $line->words,
            $work->activityOf($request->string('agent')->toString()),
        );

        if ($lines === []) {
            return Response::text(__('test_extension.tools.read_agent.nothing'));
        }

        return Response::text(implode("\n", $lines));
    }
}
