<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Models;

use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(Automation::class)]
final class AutomationLimitMigrationTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_an_existing_automation_uses_its_last_admission_when_a_limit_is_added(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->travelTo('2027-02-01T10:30:25+01:00');

        $this->app->call([new StartDueAutomations(), 'handle']);

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->dropIndex(['automation_id', 'id']);
            $table->dropColumn(['cause', 'action_key']);
        });

        Schema::table('automations', static function (Blueprint $table): void {
            $table->dropColumn(['limit', 'last_run_at', 'edited_version', 'history_version']);
        });

        $path = base_path('domain/Automation/database/migrations/2027_01_08_100000_limit_automations.php');
        $migration = require $path;

        $migration->up();

        $upgraded = $this->stored($automation->id);
        $lastRun = self::moment($upgraded->last_run_at->get());

        $this->assertSame(Limit::None, $upgraded->limit);
        $this->assertTrue($lastRun->equalTo('2027-02-01T10:30:25+01:00'));
        $this->assertSame(RunCause::Time, AutomationRun::query()->sole()->cause);
    }
}
