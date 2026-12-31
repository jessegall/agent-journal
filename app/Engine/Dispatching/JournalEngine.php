<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Enums\DispatcherFault;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Settings\Contracts\InstallationId;
use Illuminate\Support\Str;

/**
 * Gives every registered dispatcher one chance per round while this instance has the right to publish. One that a newer
 * instance replaced stands by, and takes the right again only when it is free.
 */
final class JournalEngine
{
    /**
     * The longest wait for a ring when nothing is ready.
     */
    public const int IDLE_MILLISECONDS = 250;

    /**
     * The wait between two looks while another engine has the right.
     */
    private const int STANDBY_MILLISECONDS = 1000;

    private readonly Round $round;

    /**
     * Who this engine is; none before it started.
     *
     * @var Option<EngineIdentity>
     */
    private Option $identity;

    /**
     * The generation this instance owns; none while another has the right.
     *
     * @var Option<int>
     */
    private Option $generation;

    private bool $isStopping = false;

    public function __construct(
        private readonly Dispatchers $dispatchers,
        private readonly EngineBell $bell,
        private readonly EngineOwnership $ownership,
        private readonly WaitingWorkReader $reader,
        private readonly RoundSignals $signals,
        private readonly SignalPublisher $publisher,
        private readonly RecordWorkerHeartbeat $heartbeat,
        private readonly InstallationId $installation,
    ) {
        $this->identity = new None();
        $this->round = new Round();
        $this->generation = new None();
    }

    /**
     * @param  class-string<JournalWorker>  $class
     * @param  string  $key
     */
    public function registerDispatcher(string $class, string $key): void
    {
        $this->dispatchers->register($class, $key);
    }

    /**
     * Publishes signals until asked to stop, which takes effect at the end of a round.
     */
    public function run(): void
    {
        try {
            $this->start();

            while (! $this->isStopping) {
                if (! $this->turn()) {
                    $this->pause();
                }
            }
        } finally {
            $this->close();
        }
    }

    /**
     * Listens first, then takes the right, so nothing committed in between is missed.
     */
    public function start(): void
    {
        $this->dispatchers->seal();

        $this->bell->subscribe();

        $this->identity = new Some(new EngineIdentity($this->installation->value(), (string) Str::ulid()));

        $this->claim();
    }

    /**
     * One round.
     *
     * @return bool whether to go on at once, as more may wait
     */
    public function turn(): bool
    {
        $this->heartbeat->touch();

        if ($this->generation->isEmpty()) {
            return $this->takeOverWhenFree();
        }

        $page = $this->reader->read($this->dispatchers, $this->engine(), $this->generation->get(), $this->round);

        if ($page->isEmpty()) {
            $this->generation = new None();

            return false;
        }

        return $this->publish($page->get());
    }

    /**
     * Asks the engine to stop.
     */
    public function stop(): void
    {
        $this->isStopping = true;
    }

    /**
     * Gives the right up, unless another instance has it by now, and stops listening.
     */
    public function close(): void
    {
        foreach ($this->generation as $generation) {
            $this->ownership->release($this->engine(), $generation);
        }

        $this->generation = new None();

        $this->bell->close();
    }

    /**
     * Sets the expired offers aside and publishes the signals of the ready work.
     */
    private function publish(DispatchPage $page): bool
    {
        foreach ($page->expired as $work) {
            $this->publisher->setAside($this->engine(), $work, DispatcherFault::ReceiptMissing);
        }

        $signals = $this->signals->of($this->dispatchers, $this->engine(), $page->ready);
        $pass = $this->round->numberFor($page);
        $published = $this->publisher->publish($this->engine(), $page, $pass, $signals);

        $this->round->advance($page);

        return $published > 0;
    }

    /**
     * Who this engine is.
     */
    private function engine(): EngineIdentity
    {
        return $this->identity->get();
    }

    /**
     * Takes the right to publish.
     */
    private function claim(): void
    {
        $this->generation = new Some($this->ownership->claim($this->engine(), $this->dispatchers->keys()));
    }

    /**
     * Takes the right once its owner is gone.
     */
    private function takeOverWhenFree(): bool
    {
        if (! $this->ownership->isFree($this->engine())) {
            return false;
        }

        $this->claim();

        return true;
    }

    /**
     * Waits for a ring, longer while standing by.
     */
    private function pause(): void
    {
        $milliseconds = $this->generation->isDefined() ? self::IDLE_MILLISECONDS : self::STANDBY_MILLISECONDS;

        $this->bell->waitForRing($milliseconds);
    }
}
