<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTurnReply;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Dto\TurnReply;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Domain\Core\Inboxes\Resources\MessageResource;
use Override;

/**
 * Writes the reply an agent's turn ended with in the inbox the turn worked in, as the journal itself does after the
 * turn; nothing else posts it by name.
 *
 * @extends MessageCommand<Option<MessageResource>>
 */
final readonly class WriteTurnReplyCommand extends MessageCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  string  $runId  the run whose turn ended with the reply
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a reply that answers none
     * @param  Option<string>  $turnId  the turn the reply ends; none for a reply of no known turn
     * @param  Option<string>  $closingHookId  the hook call that closed the turn; none when none did
     * @param  bool  $requiresQuestion  whether no reply is written when the turn was shown no question
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DriverRun::class)]
        public string $runId,
        public CreateMessageData $data,
        public bool $requiresQuestion,
        public Option $repliesToMessageId = new None(),
        public Option $turnId = new None(),
        public Option $closingHookId = new None(),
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

    /**
     * The turn the reply ends, in the run; none for a reply of no known turn.
     *
     * @param  DriverRun  $run
     * @return Option<TurnReply>
     */
    public function turnReplyIn(DriverRun $run): Option
    {
        foreach ($this->turnId as $turnId) {
            $closingHook = $this->closingHookId->map($run->getHookCall(...));

            return new Some(new TurnReply(RunOrigin::of($run), $turnId, $closingHook, $this->requiresQuestion));
        }

        return None::create();
    }
}
