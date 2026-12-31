<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Migrations;

use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(
    'domain/Machines/database/migrations/2027_03_27_100000_keep_what_the_owner_of_a_machine_approved.php',
)]
final class KeepWhatTheOwnerApprovedMigrationTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_a_grant_of_before_the_update_keeps_its_room_and_counts_as_personal(): void
    {
        $folder = 'domain/Machines/database/migrations';
        $migration = require base_path("{$folder}/2027_03_27_100000_keep_what_the_owner_of_a_machine_approved.php");

        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $migration->down();
        $migration->up();

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame(3, $machine->approved_places->get());
        $this->assertSame(2, $machine->grantedPlaces());
        $this->assertFalse($machine->asksMoreRoom());
        $this->assertFalse($machine->allows_by_itself);
    }
}
