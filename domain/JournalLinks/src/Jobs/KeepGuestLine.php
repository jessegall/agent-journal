<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use Domain\JournalLinks\Commands\KeepGuestLine\KeepGuestLineCommand;

/**
 * Brings the line of a message up to date as soon as the message is written, so a guest reads it at once.
 */
final readonly class KeepGuestLine implements RecoverableJob
{
    public function __construct(public string $inboxId, public string $messageId) {}

    /**
     * Runs the command that writes the line.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new KeepGuestLineCommand($this->messageId, $this->inboxId));
    }
}
