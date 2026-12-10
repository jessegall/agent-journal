<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The messages a running command produced, its models' events and its handler's yields, in the order they came, kept
 * until the bus sends them after the commit.
 */
final class MessageCollector
{
    /**
     * @var list<BusMessage>
     */
    private array $messages = [];

    /**
     * Keeps a message to send after the command commits.
     */
    public function collect(BusMessage $message): void
    {
        $this->messages[] = $message;
    }

    /**
     * Every message collected so far, leaving none behind.
     *
     * @return list<BusMessage>
     */
    public function take(): array
    {
        $messages = $this->messages;
        $this->messages = [];

        return $messages;
    }

    /**
     * Drops what was collected, as a rolled-back command does.
     */
    public function clear(): void
    {
        $this->messages = [];
    }
}
