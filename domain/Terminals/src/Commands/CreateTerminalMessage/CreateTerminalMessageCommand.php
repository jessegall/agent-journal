<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalMessage;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Writes what was typed in a terminal chat's program in its inbox, as the one who typed it, and has the others who were
 * present read it.
 *
 * @extends TerminalCommand<MessageResource>
 */
#[Atomic]
final readonly class CreateTerminalMessageCommand extends TerminalCommand
{
    /**
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  list<string>  $readerIds  the actors that already have the message, as they heard it in the program
     * @param  bool  $isClosingWords  whether the agent wrote it as it asked to stop, so it can end its turn
     */
    public function __construct(
        public string $writerId,
        public string $inboxId,
        public CreateMessageData $data,
        public array $readerIds,
        public bool $isClosingWords = false,
    ) {}
}
