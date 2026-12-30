<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Migrations;

use Closure;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\ProjectCheckoutFilters;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject('domain/Projects/database/migrations/2027_03_04_110000_index_checkouts_by_actor.php')]
final class IndexCheckoutsByActorMigrationTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_install_and_upgrade_index_an_actors_existing_checkouts(): void
    {
        [$agent, $checkout] = $this->hostWithCheckout();
        $columns = ['actor_id', 'id'];
        $file = 'domain/Projects/database/migrations/2027_03_04_110000_index_checkouts_by_actor.php';
        $migration = require base_path($file);
        $projects = $this->app->make(ProjectsApi::class);
        $filters = ProjectCheckoutFilters::forActor($agent->actorId);

        $this->assertTrue(Schema::hasIndex('project_checkouts', $columns));

        $this->outsideTestTransaction(static function () use ($migration, $projects, $checkout): void {
            $migration->down();

            $projects->endCheckout($checkout->project_id, $checkout->id);

            $migration->up();
        });

        $this->assertTrue(Schema::hasIndex('project_checkouts', $columns));
        $this->assertSame(ProjectCheckoutStatus::Ended, $projects->findCheckouts($filters)->sole()->status);
    }

    /**
     * Runs the work outside the transaction of the test, as an index made online needs, and has the next test make the
     * database anew.
     *
     * @param  Closure(): void  $work
     */
    private function outsideTestTransaction(Closure $work): void
    {
        DB::commit();

        try {
            $work();
        } finally {
            HookDatabase::invalidateMigrationDigest(DB::connection());

            RefreshDatabaseState::$migrated = false;

            DB::beginTransaction();
        }
    }
}
