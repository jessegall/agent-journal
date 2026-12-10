<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Events\OutputReadAcknowledged;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\States\AgentState;

/**
 * An agent's numbered output that went on past its wait. While it runs the state delegates; once a result is
 * recorded, or corrected, the agent is told of that revision until it reads the output, and then the state finishes.
 *
 * @deprecated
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

    public function instruction(): AgentText
    {
        $agentText = AgentText::of('core.processes.output_ended', [
            'number' => $this->number,
            'result' => $this->result,
        ]);

        return $agentText;
    }

    // ----------[ Events ]----------

    /**
     * A result or a correction of it was recorded: the agent is told of this version unless it already read it, and an
     * older version arriving late changes nothing.
     */
    public function onRunOutcomeRecorded(RunOutcomeRecorded $event): void
    {
        if ($this->isNewRunVersion($event->runId, $event->version)) {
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
        if ($this->isCurrentRun($event->runId)) {
            $this->readRevision = max($this->readRevision, $event->readVersion);
        }
    }

    // ----------[ Internals ]----------

    private function isCurrentRun(string $runId): bool
    {
        return $runId === $this->runId;
    }

    private function isNewRunVersion(string $runId, int $version): bool
    {
        return $this->isCurrentRun($runId) && $version > $this->revision;
    }
}
