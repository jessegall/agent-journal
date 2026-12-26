<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalMessage;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Writes what was typed in a terminal chat's driver in its inbox, as the one who typed it, and has the others who were
 * present read it.
 *
 * @extends TerminalCommand<MessageHeader>
 */
#[Atomic]
final readonly class CreateTerminalMessageCommand extends TerminalCommand
{
    /**
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  list<string>  $readerIds  the actors that already have the message, as they heard it in the driver
     * @param  bool  $isTurnReply  whether the agent closed its turn with it
     * @param  Option<string>  $repliesToMessageId  the message it answers
     * @param  Option<MessageCopy>  $copy  when it was written, for one that stands there in the inbox; none for now
     */
    public function __construct(
        public string $writerId,
        public string $inboxId,
        public CreateMessageData $data,
        public array $readerIds,
        public bool $isTurnReply = false,
        public Option $repliesToMessageId = new None(),
        public Option $copy = new None(),
    ) {}
}
