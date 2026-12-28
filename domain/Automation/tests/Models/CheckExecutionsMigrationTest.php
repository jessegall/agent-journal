<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Models;

use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\StartsChecks;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Automation/database/migrations/2027_02_12_112297_reserve_automation_check_executions.php')]
final class CheckExecutionsMigrationTest extends EngineTestCase
{
    use MakesAutomations;
    use StartsChecks;

    public function test_upgrade_preserves_a_check_that_waited_for_its_worker(): void
    {
        $this->assertTrue(Schema::hasTable('automation_check_executions'));
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);

        $migration = require base_path('domain/Automation/database/migrations/2027_02_12_112297_reserve_automation_check_executions.php');
        $migration->down();
        $migration->up();

        $this->assertTrue(Schema::hasTable('automation_check_executions'));
        $this->assertSame($attempt, $this->attemptOf($check));
        $this->assertFalse($this->stored($check->id)->check_started);
    }
}
