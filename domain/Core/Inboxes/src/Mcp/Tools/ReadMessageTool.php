<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\OutsiderLabels;
use App\Engine\Bus\Command;
use App\Engine\Options\Some;
use App\Engine\States\OutsideWordsReader;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\CommandTool;
use App\Mcp\ToolReceipt;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysAvailable]
#[Name('messages_read')]
#[Policy(Inbox::class, Authorize::Read)]
#[SafeWithOutsiders(chatField: new Some('inbox'))]
#[Description('inboxes.mcp.tools.read_message.description.opens_a_message')]
final class ReadMessageTool extends CommandTool
{
    protected string $command = ReadMessageCommand::class;

    public function __construct(
        private readonly OutsiderLabels $outsiders,
        private readonly OutsideWordsReader $outside,
        private readonly CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $command = parent::commandFor($request);

        assert($command instanceof ReadMessageCommand);

        foreach (Inbox::findById($command->inboxId) as $inbox) {
            $this->assertMayOpen($inbox, $command->messageId);
        }

        return $command;
    }

    /**
     * Refuses words from outside to an agent that is no member of their chat, as reading them would hold it with no way
     * out.
     */
    private function assertMayOpen(Inbox $inbox, string $messageId): void
    {
        if ($inbox->hasMember($this->current->actor())) {
            return;
        }

        foreach ($inbox->messages()->whereKey($messageId)->option() as $message) {
            if ($this->outside->closedWriterOf($message->actor_id, $inbox->id)->isDefined()) {
                throw InboxRefused::closedOutsideWords();
            }
        }
    }

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.description.message'))
                ->required(),
        ];
    }

    /**
     * The whole message, without its empty fields.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof MessageResource);

        $outside = $this->outsiders->labelOf($result->actorId)
            ->map(static fn (string $label): array => ['outside' => $label])
            ->getOrElse([]);

        return [...$outside, ...ToolReceipt::filledFieldsOf($result)];
    }
}
