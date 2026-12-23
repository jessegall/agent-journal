<?php

declare(strict_types=1);

namespace Domain\Delegation\Mcp\Tools;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Mcp\Attributes\StartsSubagent;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Projects\Enums\DispatchMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[StartsSubagent]
#[Name('agents_dispatch')]
#[UseWords('delegation.mcp.tools.dispatch.done')]
#[Description('delegation.mcp.tools.dispatch.description')]
final class DispatchAgentTool extends CommandTool
{
    protected string $command = DispatchAgentCommand::class;

    public function __construct(private readonly AccountProviderRegistry $providers) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $modes = array_column(DispatchMode::cases(), 'value');
        $providers = $this->providers->keys();

        return [
            'profile' => $schema->string()->description(__('delegation.mcp.tools.dispatch.profile'))->required(),
            'role' => $schema->string()->description(__('delegation.mcp.tools.dispatch.role'))->required(),
            'work' => $schema->string()->description(__('delegation.mcp.tools.dispatch.work'))->required(),
            'provider' => $schema->string()->enum($providers)->description(__('delegation.mcp.tools.dispatch.provider')),
            'model' => $schema->string()->description(__('delegation.mcp.tools.dispatch.model')),
            'effort' => $schema->string()->description(__('delegation.mcp.tools.dispatch.effort')),
            'image' => $schema->string()->description(__('delegation.mcp.tools.dispatch.image')),
            'workspaceMode' => $schema->string()->enum($modes)->description(__('delegation.mcp.tools.dispatch.mode')),
            'requestKey' => $schema->string()->description(__('delegation.mcp.tools.dispatch.key')),
            'task' => $schema->string()->description(__('delegation.mcp.tools.dispatch.task')),
        ];
    }
}
