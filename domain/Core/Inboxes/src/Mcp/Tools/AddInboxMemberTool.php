<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('inboxes_add_member')]
#[Policy(Inbox::class, Authorize::Update)]
#[Description('inboxes.mcp.tools.add_inbox_member.description')]
final class AddInboxMemberTool extends CommandTool
{
    protected string $command = AddInboxMemberCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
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
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.add_inbox_member.inbox.description'))
                ->required(),
            'member' => $schema->string()
                ->description(__('inboxes.mcp.tools.add_inbox_member.member.description'))
                ->required(),
        ];
    }

    /**
     * The command for the actor the call names; refused for an agent of another user.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $command = parent::commandFor($request);

        assert($command instanceof AddInboxMemberCommand);

        $this->workers->assertOpenTo($this->current->actor(), $command->memberId);
        $this->gate->assertMayAdd($this->current->actor()->actorId(), $command->inboxId, $command->memberId);

        return $command;
    }
}
