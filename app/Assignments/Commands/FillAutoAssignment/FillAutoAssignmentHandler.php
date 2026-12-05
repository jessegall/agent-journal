<?php

declare(strict_types=1);

namespace App\Assignments\Commands\FillAutoAssignment;

use App\Access\Contracts\CleanupAdmission;
use App\Assignments\AssignmentCapacity;
use App\Assignments\AutoAssignmentAvailability;
use App\Assignments\AutoAssignmentOutcome;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Assignments\Contracts\AssignedWorkQuery;
use App\Assignments\Contracts\AssignmentProviders;
use App\Bus\Contracts\CommandHandler;
use App\Records\Models\AutoAssignment;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\AutoAssignmentFact;
use App\Support\Data\RecordIdentity;
use App\Support\Time\Contracts\ServerClock;
use Generator;

/**
 * Under the locked configuration, picks one candidate the agent may hold while it has room, assigns it, and records
 * the serve only when the assignment changed.
 */
final readonly class FillAutoAssignmentHandler implements CommandHandler
{
    public function __construct(
        private CleanupAdmission $cleanup,
        private ServerClock $clock,
        private AutoAssignmentAvailability $availability,
        private AssignmentProviders $providers,
        private AssignedWorkQuery $work,
        private AssignmentCapacity $capacity,
    ) {}

    /**
     * @return Generator<int, AssignRecordForCleanupCommand, AssignmentResult, AutoAssignmentOutcome>
     */
    public function handle(FillAutoAssignmentCommand $command): Generator
    {
        $this->cleanup->assertCleanupGranted(AssignRecordForCleanupCommand::FILL_SCOPE);
        $locked = AutoAssignment::findLockedFor($command->key);

        if ($locked->isEmpty() || ! $locked->get()->enabled) {
            return AutoAssignmentOutcome::off();
        }

        $assignment = $locked->get();
        $outcome = yield from $this->fill($assignment->toFact());

        if ($outcome->isAssigned()) {
            $assignment->markServedAt($this->clock->now());
        }

        return $outcome;
    }

    /**
     * @return Generator<int, AssignRecordForCleanupCommand, AssignmentResult, AutoAssignmentOutcome>
     */
    private function fill(AutoAssignmentFact $fact): Generator
    {
        if (! $this->availability->allows($fact)) {
            return AutoAssignmentOutcome::unavailable();
        }

        $actor = $fact->key->actor;
        $type = $fact->key->assignableType;
        $holder = AssigneeIdentity::ofActorReference($actor);
        $this->providers->assigneeProvider($holder->type)->requireEligible($holder);
        $held = $this->work->count($type, $holder);
        $capacity = min(1, $this->capacity->available($fact, $held));

        if ($capacity === 0) {
            return AutoAssignmentOutcome::full();
        }

        $candidates = $this->providers->candidatesFactory($fact->candidates->type)->open($fact->candidates, $actor);
        $assigner = $this->providers->autoAssigner($type);
        $candidates = $assigner->pick($actor, $candidates, $capacity)->ids;

        if ($candidates === []) {
            return AutoAssignmentOutcome::noCandidate();
        }

        $record = new RecordIdentity($type, $candidates[0]);
        $assigner->requireCandidate($record);
        $assignmentChange = yield new AssignRecordForCleanupCommand($record, $holder);

        if ($assignmentChange->hasChanges()) {
            return AutoAssignmentOutcome::assigned($record);
        }

        return AutoAssignmentOutcome::unchanged();
    }
}
