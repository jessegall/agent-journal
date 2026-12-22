<?php

declare(strict_types=1);

namespace App\Engine\Bus;

/**
 * Sends the messages a command kept in the outbox and never got to send, as after a crash right after its commit.
 */
final readonly class LeftMessageSender
{
    public function __construct(private BusOutbox $outbox, private CommandBus $commands) {}

    /**
     * Sends each left message on its own.
     */
    public function __invoke(): void
    {
        $this->outbox->sendLeft($this->commands->sendLeft(...));
    }
}
