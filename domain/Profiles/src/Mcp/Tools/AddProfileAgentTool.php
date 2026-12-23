<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('profiles_add_agent')]
#[Description('profiles.mcp.tools.add_agent.description')]
final class AddProfileAgentTool extends CommandTool
{
    protected string $command = AddProfileAgentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()
                ->description(__('profiles.mcp.tools.add_agent.profile.description'))
                ->required(),
            'actor' => $schema->string()->description(__('profiles.mcp.tools.add_agent.actor.description'))->required(),
        ];
    }

    /**
     * The command for the agent the call names as its actor, which is not the one that runs it.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return parent::commandFor($request->merge(['agentActor' => $request->get('actor')]));
    }
}
