<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Processes\Events\OutputReadAcknowledged;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessRun;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\OutputStart;
use App\Support\Data\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent's numbered output that went on past its wait. While it runs the state delegates; once a result is
 * recorded, or corrected, the agent is told of that revision until it reads the output, and then the state finishes.
 */
#[StateType('core.processes.output', schemaVersion: 1)]
final class OutputState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private int $number = 0;

    /**
     * The revision of the run's result: 0 while it runs, raised by the first result and by each correction.
     */
    private int $revision = 0;

    /**
     * The revision the agent had been told of when it last read the output.
     */
    private int $readRevision = 0;

    private string $result = '';

    private readonly string $runId;

    public function __construct(OutputStart $start)
    {
        $this->runId = $start->runId;
        $this->number = $start->number;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->runId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(ProcessRun::linkType(), $this->runId);
    }

    public function isFinished(): bool
    {
        return $this->revision > 0 && $this->readRevision >= $this->revision;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->revision > $this->readRevision;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        $agentText = AgentText::of('core.processes.output_ended', [
            'number' => $this->number,
            'result' => $this->result,
        ]);

        return new Some($agentText);
    }

    // ----------[ Events ]----------

    /**
     * A result or a correction of it was recorded: the agent is told of this version unless it already read it, and an
     * older version arriving late changes nothing.
     */
    public function onRunOutcomeRecorded(RunOutcomeRecorded $event): void
    {
        if ($event->runId === $this->runId && $event->version > $this->revision) {
            $this->revision = $event->version;
            $this->result = $event->result->value;
        }
    }

    /**
     * The agent read the output at a version: that version has reached it, whichever fact arrived first; a later
     * correction is told again.
     */
    public function onOutputReadAcknowledged(OutputReadAcknowledged $event): void
    {
        if ($event->runId === $this->runId) {
            $this->readRevision = max($this->readRevision, $event->readVersion);
        }
    }
}
