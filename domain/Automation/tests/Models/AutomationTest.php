<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Models;

use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(Automation::class)]
#[TestSubject(Automation::class)]
final class AutomationTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_an_occurrence_gets_one_run(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $occurrence = self::occurrenceOf($automation);

        $run = $this->admit($automation->id, $occurrence)->get();
        $again = $this->admit($automation->id, $occurrence);

        $this->assertSame(RunStatus::Waiting, $run->status);
        $this->assertSame($automation->id, $run->automation_id);
        $this->assertSame(1, $run->version);
        $this->assertTrue($run->scheduled_at->equalTo('2027-02-01T09:30:00Z'));
        $this->assertTrue($run->receipt->isEmpty());
        $this->assertTrue($again->isEmpty());
        $this->assertTrue($this->stored($automation->id)->next_at->isEmpty());
        $this->assertDatabaseCount('automation_runs', 1);
    }

    public function test_an_automation_that_was_switched_after_the_pick_admits_nothing(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $occurrence = self::occurrenceOf($automation);

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));
        $this->assertTrue($this->admit($automation->id, $occurrence)->isEmpty());

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(true, 2)));

        $this->assertTrue($this->admit($automation->id, $occurrence)->isEmpty());

        $this->assertDatabaseCount('automation_runs', 0);
    }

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
