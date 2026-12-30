<?php

declare(strict_types=1);

namespace Domain\Terminals\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Policies\MachineAgentPolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Moves an agent after its user names the destination in a message.
 */
#[Name('agents_move')]
#[RequiresSkill('connected-machines')]
#[UseWords('terminals.mcp.move.done')]
#[Policy(MachineAgent::class, Authorize::Use)]
#[Description('terminals.mcp.move.description')]
final class MoveMachineAgentTool extends CommandTool
{
    protected string $command = MoveMachineAgentCommand::class;

    public function __construct(private readonly CurrentActor $current, private readonly MachineAgentPolicy $policy) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('terminals.mcp.move.agent')),
            'machine' => $schema->string()->description(__('terminals.mcp.move.machine'))->required(),
            'message' => $schema->string()->description(__('terminals.mcp.move.message'))->required(),
            'useSavedSnapshot' => $schema->boolean()->description(__('terminals.mcp.move.saved')),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): MoveMachineAgentCommand
    {
        $actor = $this->current->actor();
        $agent = $request->string('agent', $actor->actorId())->toString();
        $chats = TerminalChat::query()->forAgent($agent)->select('driver_run_id');

        $source = MachineAgent::query()->whereIn('run_id', $chats)->latest('id')->option()
            ->filter($this->policy->use($actor, ?))
            ->getOrThrow(MachineStartRefused::cannotMove());

        $data = MoveMachineAgentData::validateAndCreate($request->all(['machine', 'message', 'useSavedSnapshot']));

        return new MoveMachineAgentCommand($source->id, $data);
    }
}
