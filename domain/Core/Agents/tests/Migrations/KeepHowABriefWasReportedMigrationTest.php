<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Migrations;

use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Agents/database/migrations/2028_01_16_100000_keep_how_a_brief_was_reported.php')]
final class KeepHowABriefWasReportedMigrationTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string MIGRATION = '2028_01_16_100000_keep_how_a_brief_was_reported.php';

    public function test_work_given_before_the_update_still_waits_for_its_report(): void
    {
        $this->actor();
        Queue::fake();
        $this->assignedFamily();
        $columns = ['result_type', 'result_id', 'stopped_run_id'];
        Schema::table('agent_assignments', static fn (Blueprint $table): mixed => $table->dropColumn($columns));

        $migration = require base_path('domain/Core/Agents/database/migrations/'.self::MIGRATION);
        $migration->up();

        $work = AgentAssignment::query()->sole();

        $this->assertFalse($work->isAnsweredWithRecord());
        $this->assertTrue($work->result()->isEmpty());
        $this->assertTrue(AgentAssignment::query()->withoutReport()->exists());
    }
}
