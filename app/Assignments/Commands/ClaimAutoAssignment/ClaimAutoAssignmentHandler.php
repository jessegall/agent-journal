<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ClaimAutoAssignment;

use App\Access\Contracts\MaintenanceAdmission;
use App\Assignments\AssignmentRoom;
use App\Assignments\AutoAssignmentAvailability;
use App\Assignments\AutoAssignmentOutcome;
use App\Assignments\Commands\AssignRecordForMaintenance\AssignRecordForMaintenanceCommand;
use App\Assignments\Contracts\AssignedWorkResolver;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AutoAssignmentWriter;
use App\Bus\Contracts\CommandHandler;
use App\Support\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\AutoAssignmentFact;
use App\Support\RecordIdentity;
use Generator;

final readonly class ClaimAutoAssignmentHandler implements CommandHandler
{
    public function __construct(
        private MaintenanceAdmission $maintenance,
        private AutoAssignmentWriter $writer,
        private AutoAssignmentAvailability $availability,
        private AssignmentProviders $providers,
        private AssignedWorkResolver $work,
        private AssignmentRoom $room,
    ) {}

    /**
     * @return Generator<int, AssignRecordForMaintenanceCommand, AssignmentResult, AutoAssignmentOutcome>
     */
    public function handle(ClaimAutoAssignmentCommand $command): Generator
    {
        $this->maintenance->assertMaintenanceGranted(AssignRecordForMaintenanceCommand::FILL_SCOPE);

        return yield from $this->writer->claim($command->key, $this->claim(...));
    }

    /**
     * @return Generator<int, AssignRecordForMaintenanceCommand, AssignmentResult, AutoAssignmentOutcome>
     */
    private function claim(AutoAssignmentFact $fact): Generator
    {
        if (! $this->availability->allows($fact)) {
            return AutoAssignmentOutcome::unavailable();
        }

        $actor = $fact->key->actor;
        $type = $fact->key->assignableType;
        $holder = AssigneeIdentity::ofActorReference($actor);
        $this->providers->assigneeProvider($holder->type)->requireEligible($holder);
        $held = $this->work->count($type, $holder);
        $room = min(1, $this->room->available($fact, $held));

        if ($room === 0) {
            return AutoAssignmentOutcome::full();
        }

        $pool = $this->providers->poolFactory($fact->pool->type)->open($fact->pool, $actor);
        $assigner = $this->providers->autoAssigner($type);
        $candidates = $assigner->pick($actor, $pool, $room)->ids;

        if ($candidates === []) {
            return AutoAssignmentOutcome::noCandidate();
        }

        $record = new RecordIdentity($type, $candidates[0]);
        $assigner->requireCandidate($record);
        $assignmentChange = yield new AssignRecordForMaintenanceCommand($record, $holder);

        if ($assignmentChange->hasChanges()) {
            return AutoAssignmentOutcome::assigned($record);
        }

        return AutoAssignmentOutcome::unchanged();
    }
}
