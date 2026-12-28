<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Migrations;

use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Projects/database/migrations/2027_02_13_001972_end_the_checkouts_deleted_agents_left.php')]
final class EndCheckoutsOfDeletedAgentsMigrationTest extends EngineTestCase
{
    use SeedsNativeHosts;

    private const string MIGRATION = '2027_02_13_001972_end_the_checkouts_deleted_agents_left.php';

    public function test_what_a_deleted_agent_left_in_the_folders_of_others_ends_and_its_own_copy_stays(): void
    {
        [$gone, $left] = $this->hostWithCheckout();
        [$there, $used] = $this->hostWithCheckout();
        [$writer, $copy] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        $this->loseAgent($gone);
        $this->loseAgent($writer);

        $migration = require base_path('domain/Projects/database/migrations/'.self::MIGRATION);

        $migration->up();

        $this->assertSame(ProjectCheckoutStatus::Ended, $left->fresh()->status);
        $this->assertSame(ProjectCheckoutStatus::Ready, $used->fresh()->status);
        $this->assertSame(ProjectCheckoutStatus::Ready, $copy->fresh()->status);
        $this->assertNotSame($gone->actorId, $there->actorId);
    }

    /**
     * Takes the agent away as an earlier version did, which left its checkouts.
     */
    #[WritesRecords('an agent that an earlier version deleted without ending what it held')]
    private function loseAgent(AgentResource $agent): void
    {
        DB::table('agents')->where('id', $agent->id)->delete();
    }
}
