<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CleanUpSubagent\CleanUpSubagentCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('agents_clean_up')]
#[UseWords('agents.mcp.tools.clean_up.done')]
#[Policy(Agent::class, Authorize::Update)]
#[Description('agents.mcp.tools.clean_up.description')]
final class CleanUpSubagentTool extends CommandTool
{
    protected string $command = CleanUpSubagentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('agents.mcp.tools.clean_up.agent.description'))->required(),
            'lostFiles' => $schema->array()
                ->items($schema->string())
                ->description(__('agents.mcp.tools.clean_up.lost_files.description')),
        ];
    }
}
