<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Models;

use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Agents/database/migrations/2027_02_12_122296_index_agent_starts_by_status.php')]
final class AgentStartIndexMigrationTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_install_and_upgrade_index_starts_by_status_without_changing_existing_rows(): void
    {
        $columns = ['status', 'id'];
        $this->assertTrue(Schema::hasIndex('agent_starts', $columns));

        $migration = require base_path('domain/Core/Agents/database/migrations/2027_02_12_122296_index_agent_starts_by_status.php');
        $migration->down();
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $id = $this->startOf($agent)->id;

        $migration->up();

        $this->assertTrue(Schema::hasIndex('agent_starts', $columns));
        $start = $this->startOf($agent);
        $this->assertSame([$id, AgentStartStatus::Running], [$start->id, $start->status]);
    }
}
