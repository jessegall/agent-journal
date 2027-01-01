<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTurnReply;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Domain\Core\Inboxes\Resources\MessageResource;
use Override;

/**
 * Writes the reply an agent's turn ended with in the inbox the turn worked in, as the journal itself does after the
 * turn; nothing else posts it by name.
 *
 * @extends MessageCommand<MessageResource>
 */
#[InternalCommand]
final readonly class WriteTurnReplyCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  string  $runId  the run whose turn ended with the reply
     * @param  CreateMessageData  $data
     * @param  list<string>  $turnIds  the messages the turn took
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a reply that answers none
     * @param  Option<CarbonInterface>  $writtenAt  when the agent began it, where it then stands in the inbox; none for now
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DriverRun::class)]
        public string $runId,
        public CreateMessageData $data,
        public array $turnIds = [],
        #[Child(Message::class, under: new Some('inboxId'))]
        public Option $repliesToMessageId = new None(),
        public Option $writtenAt = new None(),
    ) {}

    /**
     * The inboxes of the messages the words answer with the reply command.
     */
    #[Override]
    public function furtherRootIds(): array
    {
        return [Inbox::class => array_column($this->taggedText()->replies, 'inboxId')];
    }

    /**
     * The words of the turn, split at each reply command in them.
     */
    public function taggedText(): TaggedReplyText
    {
        return new TaggedReply()->textOf($this->data->body);
    }
}
