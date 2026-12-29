<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Command;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('inboxes_create')]
#[Description('inboxes.mcp.tools.create_inbox.description')]
final class CreateInboxTool extends CommandTool
{
    protected string $command = CreateInboxCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly RecordTypeRegistry $types,
        private readonly WorkerAccess $workers,
        private readonly AgentMessageGate $gate,
    ) {}

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'label' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_inbox.label.description'))
                ->required(),
            'members' => $schema->array()
                ->items($schema->string())
                ->description(__('inboxes.mcp.tools.create_inbox.members.description')),
        ];
    }

    /**
     * Makes the command that creates the inbox with its members, the agent that calls the tool among them; refused
     * with an agent of another user.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $actor = $this->current->actor();
        $namedIds = array_map($this->types->actorIdOf(...), $request->array('members'));

        foreach ($namedIds as $namedId) {
            $this->workers->assertOpenTo($actor, $namedId);
        }

        $memberIds = array_values(array_unique([$actor->actorId(), ...$namedIds]));

        $this->gate->assertMayOpen($actor->actorId(), $memberIds, isAnswered: true);

        return new CreateInboxCommand(CreateInboxData::from($request), $memberIds);
    }
}
