<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CompletingCommand;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Bus\Contracts\OutlivesRefusal;
use App\Engine\Bus\Exceptions\EventRaiseRefused;
use App\Engine\Domains\Contracts\Journal;
use Closure;

/**
 * The messages a running command produced, its models' events and its handler's yields, in order, until the bus sends
 * them after the commit; a command that completes the running one goes before the others.
 */
final class MessageCollector
{
    /**
     * @var list<BusMessage>
     */
    private array $messages = [];

    /**
     * @var list<BusMessage>
     */
    private array $completing = [];

    /**
     * Whether what is collected now belongs before the other messages.
     */
    private bool $isAhead = false;

    /**
     * Whether a command runs that sends what is collected.
     */
    private bool $isOpen = false;

    public function __construct(private readonly Journal $journal, private readonly MessageRecorder $recorder) {}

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

        if ($message instanceof CompletingCommand) {
            $this->recorder->collected($message);

            $this->completing[] = $message;

            return;
        }

        $collected = [$message, ...$this->jobsOf($message)];

        foreach ($collected as $sentLater) {
            $this->recorder->collected($sentLater);
        }

        if ($this->isAhead) {
            array_push($this->completing, ...$collected);
        } else {
            array_push($this->messages, ...$collected);
        }
    }

    /**
     * Runs the work and keeps what it collects before the other messages, as the work completes the running command.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function collectAhead(Closure $work): mixed
    {
        $wasAhead = $this->isAhead;

        $this->isAhead = true;

        try {
            return $work();
        } finally {
            $this->isAhead = $wasAhead;
        }
    }

    /**
     * The jobs the domains start for the message.
     *
     * @param  BusMessage  $message
     * @return list<BusMessage>
     */
    private function jobsOf(BusMessage $message): array
    {
        $jobs = [];

        foreach ($this->journal->extensions()->implementing(EventJobSource::class)->make() as $source) {
            array_push($jobs, ...$source->jobFor($message));
        }

        return $jobs;
    }

    /**
     * The messages collected so far, which stay collected.
     *
     * @return list<BusMessage>
     */
    public function pending(): array
    {
        return [...$this->completing, ...$this->messages];
    }

    /**
     * Every collected message, which are then let go of.
     *
     * @return list<BusMessage>
     */
    public function pullAll(): array
    {
        $messages = $this->pending();

        $this->clear();

        return $messages;
    }

    /**
     * Whether a command runs that sends what is collected.
     */
    public function isOpen(): bool
    {
        return $this->isOpen;
    }

    /**
     * The collected messages that are sent though the command fails.
     *
     * @return list<OutlivesRefusal>
     */
    public function outliving(): array
    {
        return array_values(array_filter(
            $this->pending(),
            static fn (BusMessage $message): bool => $message instanceof OutlivesRefusal,
        ));
    }

    /**
     * Drops what was collected, as a rolled-back command does.
     */
    public function clear(): void
    {
        $this->messages = [];
        $this->completing = [];
        $this->isOpen = false;
    }
}
