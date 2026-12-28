<?php

declare(strict_types=1);

namespace Domain\Delegation\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\StartsAgent;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Support\AgentJobSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[StartsAgent]
#[Name('agents_dispatch')]
#[RequiresSkill('subagents')]
#[UseWords('delegation.mcp.tools.dispatch.done')]
#[Description('delegation.mcp.tools.dispatch.description')]
final class DispatchAgentTool extends CommandTool
{
    protected string $command = DispatchAgentCommand::class;

    public function __construct(private readonly AgentJobSchema $jobs) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('delegation.mcp.tools.dispatch.profile'))->required(),
            ...$this->jobs->ofJob($schema),
            ...$this->jobs->ofPlace($schema),
        ];
    }
}
