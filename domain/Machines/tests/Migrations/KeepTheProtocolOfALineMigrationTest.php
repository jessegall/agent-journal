<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Migrations;

use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(
    'domain/Machines/database/migrations/2027_03_28_100000_keep_the_protocol_a_machine_named_on_its_line.php',
)]
final class KeepTheProtocolOfALineMigrationTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_a_line_from_before_the_update_counts_as_protocol_1(): void
    {
        $folder = 'domain/Machines/database/migrations';
        $migration = require base_path("{$folder}/2027_03_28_100000_keep_the_protocol_a_machine_named_on_its_line.php");

        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        [, $offer] = $this->offerProcessLine();

        $migration->down();
        $migration->up();

        $this->assertSame(1, MachineOffer::query()->findOrFail($offer->id)->protocol);
    }
}
