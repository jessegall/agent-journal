<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_17_100100_keep_the_machine_network_under_machines.php')]
final class MachineNetworkSettingMigrationTest extends EngineTestCase
{
    private const string PATH = 'domain/Terminals/database/migrations/2027_02_17_100100_keep_the_machine_network_under_machines.php';

    #[WritesRecords('a setting under the name of the release before')]
    public function test_the_network_choice_keeps_its_value_and_can_go_back(): void
    {
        $row = ['id' => (string) Str::ulid(), 'key' => 'terminals.machine_network', 'value' => '"network"'];

        DB::table('setting_values')->insert($row);

        $migration = require base_path(self::PATH);

        $migration->up();

        $this->assertSame('"network"', DB::table('setting_values')->where('key', 'machines.network')->value('value'));

        $migration->down();

        $this->assertTrue(DB::table('setting_values')->where('key', 'terminals.machine_network')->exists());
    }
}
