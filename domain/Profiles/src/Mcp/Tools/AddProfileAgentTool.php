<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Command;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Models\Profile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('profiles')]
#[Name('profiles_add_agent')]
#[Policy(Profile::class, Authorize::Read)]
#[Description('profiles.mcp.tools.add_agent.description')]
final class AddProfileAgentTool extends CommandTool
{
    protected string $command = AddProfileAgentCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly RecordTypeRegistry $types,
        private readonly WorkerAccess $workers,
    ) {}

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
     * The command for the agent the call names as its actor, which is not the one that runs it; refused for an agent of
     * another user.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $agentActorId = $this->types->actorIdOf($request->string('actor')->toString());

        $this->workers->assertOpenTo($this->current->actor(), $agentActorId);

        return parent::commandFor($request->merge(['agentActor' => $agentActorId]));
    }
}
