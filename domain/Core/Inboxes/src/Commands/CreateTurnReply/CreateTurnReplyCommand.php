<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TurnReply;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Writes the reply an agent's turn ended with in the inbox the turn worked in, as the journal itself does after the
 * turn; nothing else posts it by name.
 */
final readonly class CreateTurnReplyCommand extends MessageCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  string  $runId  the run whose turn ended with the reply
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a reply that answers none
     * @param  Option<string>  $turnId  the turn the reply ends; none for a reply of no known turn
     * @param  Option<string>  $closingHookId  the hook call that closed the turn; none when none did
     * @param  bool  $answersOnly  whether no reply is written when the turn was shown no question
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DriverRun::class)]
        public string $runId,
        public CreateMessageData $data,
        public Option $repliesToMessageId,
        public Option $turnId,
        public Option $closingHookId,
        public bool $answersOnly,
    ) {}

    /**
     * The turn the reply ends, in the run; none for a reply of no known turn.
     *
     * @return Option<TurnReply>
     */
    public function turnReplyIn(DriverRun $run): Option
    {
        foreach ($this->turnId as $turnId) {
            return new Some(new TurnReply(RunOrigin::of($run), $turnId, $this->closingHookId, $this->answersOnly));
        }

        return None::create();
    }
}
