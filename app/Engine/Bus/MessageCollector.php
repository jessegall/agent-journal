<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Bus\Exceptions\EventRaiseRefused;
use App\Engine\Domains\Contracts\Journal;

/**
 * The messages a running command produced, its models' events and its handler's yields, in order, until the bus sends
 * them after the commit.
 */
final class MessageCollector
{
    /**
     * @var list<BusMessage>
     */
    private array $messages = [];

    /**
     * Whether a command runs that sends what is collected.
     */
    private bool $isOpen = false;

    public function __construct(private readonly Journal $journal) {}

    /**
     * Starts to collect for a command that begins.
     */
    public function open(): void
    {
        $this->isOpen = true;
    }

    /**
     * Adds a message to send after the command commits; refused while none runs.
     */
    public function collect(BusMessage $message): void
    {
        if (! $this->isOpen) {
            throw EventRaiseRefused::for($message::class);
        }

        $this->messages[] = $message;

        $sources = $this->journal->extensions()->implementing(EventJobSource::class);

        foreach ($sources->make() as $source) {
            array_push($this->messages, ...$source->jobFor($message));
        }
    }

    /**
     * Every message collected so far, leaving none behind.
     *
     * @return list<BusMessage>
     */
    /**
     * The messages collected so far, which stay collected.
     *
     * @return list<BusMessage>
     */
    public function pending(): array
    {
        return $this->messages;
    }

    /**
     * Every collected message, which are then let go of.
     *
     * @return list<BusMessage>
     */
    public function pullAll(): array
    {
        $messages = $this->messages;

        $this->clear();

        return $messages;
    }

    /**
     * Drops what was collected, as a rolled-back command does.
     */
    public function clear(): void
    {
        $this->messages = [];
        $this->isOpen = false;
    }
}
