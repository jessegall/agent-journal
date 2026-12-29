<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Domain\Machines\MachinesDomain;
use Domain\Terminals\TerminalsDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_17_100000_switch_machines_off_where_terminals_is_off.php')]
final class MachinesSwitchMigrationTest extends EngineTestCase
{
    private const string PATH = 'domain/Terminals/database/migrations/2027_02_17_100000_switch_machines_off_where_terminals_is_off.php';

    public function test_machines_stay_on_where_terminals_is_on(): void
    {
        (require base_path(self::PATH))->up();

        $this->assertFalse(DB::table('domain_switches')->where('domain', MachinesDomain::class)->exists());
    }

    #[WritesRecords('terminals switched off on the release before')]
    public function test_machines_are_switched_off_where_terminals_is_off(): void
    {
        DB::table('domain_switches')->insert([
            'id' => (string) Str::ulid(),
            'domain' => TerminalsDomain::class,
            'is_on' => false,
        ]);

        (require base_path(self::PATH))->up();

        $this->assertFalse((bool) DB::table('domain_switches')->where('domain', MachinesDomain::class)->value('is_on'));
    }
}
