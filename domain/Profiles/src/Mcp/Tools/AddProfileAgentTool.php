<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Makes an agent work by a profile, in place of the one it had.')]
final class AddProfileAgentTool extends CommandTool
{
    protected string $name = 'profiles_add_agent';

    protected string $command = AddProfileAgentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description('The id of the profile.')->required(),
            'actor' => $schema->string()->description('The actor id of the agent.')->required(),
        ];
    }
}
