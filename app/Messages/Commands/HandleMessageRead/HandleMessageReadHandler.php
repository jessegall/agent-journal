<?php

declare(strict_types=1);

namespace App\Messages\Commands\HandleMessageRead;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Enums\ReaderAction;
use App\Messages\Message\MessageWork;

/**
 * Admits the dispatching actor's independent grant on the message; a reader never takes part for someone else.
 */
final readonly class HandleMessageReadHandler implements CommandHandler
{
    public function __construct(private MessageWork $work) {}

    public function handle(HandleMessageReadCommand $command): bool
    {
        return $this->work->admit($command->messageId, $command->dispatchedBy(), ReaderAction::Participate);
    }
}
