<?php

declare(strict_types=1);

namespace App\Messages\Commands\ClaimMessage;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Enums\ReaderAction;
use App\Messages\Message\MessageWork;

/**
 * Admits the dispatching actor's exclusive claim on the message; a reader never claims for someone else.
 */
final readonly class ClaimMessageHandler implements CommandHandler
{
    public function __construct(private MessageWork $work) {}

    public function handle(ClaimMessageCommand $command): bool
    {
        return $this->work->admit($command->messageId, $command->dispatchedBy(), ReaderAction::Claim);
    }
}
