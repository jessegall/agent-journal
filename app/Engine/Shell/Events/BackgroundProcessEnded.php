<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Override;
use App\Engine\Shell\Enums\StopReason;

/**
 * A process an agent started beside its work ended, or was stopped by someone else.
 */
final readonly class BackgroundProcessEnded implements ProcessEvent, ProcessLineEvent, RecordSettledEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the few words the agent gave it
     * @param  bool  $isOfNative  whether a native child of the agent started it, which reads its end itself
     * @param  Option<int>  $exitCode  the code it ended with; none for one that was stopped
     * @param  bool  $isEndUnknown  whether its program could not be reached, so nobody knows that it ended
     * @param  Option<int>  $number
     * @param  Option<int>  $idleMinutes  how long it did nothing when the journal stopped it for that
     * @param  Option<StopReason>  $stopReason  why it was stopped; none for one that ended by itself
     * @param  Option<string>  $stopperActorId  who stopped it, for one that was requested
     * @param  bool  $isReportedByDriver  whether the driver tells the agent of the end itself
     * @param  bool  $isJournalWork  whether the journal did it itself, and gives its result in its own way
     * @param  Option<string>  $lastLines  the last lines it printed, for one whose end is quoted
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public bool $isOfNative,
        public Option $exitCode,
        public bool $isEndUnknown = false,
        public Option $number = new None(),
        public Option $idleMinutes = new None(),
        public Option $stopReason = new None(),
        public Option $stopperActorId = new None(),
        public bool $isReportedByDriver = false,
        public bool $isJournalWork = false,
        public Option $lastLines = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settledRecord(): Option
    {
        return new Some(RecordReference::to(Process::class, $this->processId));
    }
}
