<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Data\CauseData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Finds out what led to a message: the work it is written in, and for an agent also what it read in its turn. A message
 * a person writes has no cause, and costs no query.
 */
final readonly class MessageCauseReader
{
    public function __construct(
        private CauseChain $chain,
        private CurrentRun $run,
        private DriverRunStore $runs,
    ) {}

    /**
     * What led to a message the actor writes now.
     *
     * @param  Actor  $writer
     * @param  list<CauseData>  $answered  what led to the messages it answers
     * @return Option<CauseData>
     */
    public function causeOf(Actor $writer, array $answered = []): Option
    {
        return $this->run->origin()
            ->map(fn (RunOrigin $origin): Option => $this->causeInRun($writer, $origin->runId, $answered))
            ->getOrCall($this->chain->current(...));
    }

    /**
     * What led to a message the agent writes in the run.
     *
     * @param  Actor  $writer
     * @param  string  $runId
     * @param  list<CauseData>  $answered  what led to the messages it answers
     * @return Option<CauseData>
     */
    public function causeInRun(Actor $writer, string $runId, array $answered = []): Option
    {
        $causes = [...$this->chain->current(), ...$answered, ...$this->causesReadBy($writer, $runId)];

        return Option::fromValue(array_first($causes))
            ->map(static fn (CauseData $cause): CauseData => array_reduce(
                array_slice($causes, 1),
                static fn (CauseData $joined, CauseData $other): CauseData => $joined->joinedWith($other),
                $cause,
            ))
            ->map(static fn (CauseData $cause): CauseData => $cause->deeper());
    }

    /**
     * What led to the messages the agent read since the newest turn of the run began.
     *
     * @param  Actor  $writer
     * @param  string  $runId
     * @return list<CauseData>
     */
    private function causesReadBy(Actor $writer, string $runId): array
    {
        $causes = [];
        $read = Message::queryUnder(Inbox::query())->causedAndReadSince($writer, $this->runs->startOfTurn($runId));

        foreach ($read->oldestFirst()->get() as $message) {
            array_push($causes, ...$message->cause);
        }

        return $causes;
    }
}
