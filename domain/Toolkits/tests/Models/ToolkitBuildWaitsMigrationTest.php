<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Models;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject('domain/Toolkits/database/migrations/2028_02_12_100000_keep_who_awaits_toolkit_image_builds.php')]
final class ToolkitBuildWaitsMigrationTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;

    public function test_install_and_upgrade_keep_existing_images_and_builds_without_waiters(): void
    {
        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
        $this->observeTarget('claude');
        $this->observeTarget('codex');
        $image = $this->createImage('Search', ['search']);
        $this->buildImage($image);
        $build = $this->buildsOfImage($image)->firstOrFail();

        $this->assertSame([], $this->storedImage($image)->build_waits->items());
        $this->assertSame([], $build->waiting_actor_ids);

        $this->upgradeExistingTables();

        $this->assertSame([], $this->storedImage($image)->build_waits->items());
        $this->assertSame([], $build->refresh()->waiting_actor_ids);
    }

    /**
     * Runs the upgrade on old rows with no test transaction around the online index.
     */
    private function upgradeExistingTables(): void
    {
        $file = 'domain/Toolkits/database/migrations/2028_02_12_100000_keep_who_awaits_toolkit_image_builds.php';
        $migration = require base_path($file);

        DB::commit();

        try {
            Schema::dropColumns('toolkit_images', ['build_waits']);
            Schema::dropColumns('toolkit_builds', ['waiting_actor_ids']);

            $migration->up();
        } finally {
            HookDatabase::invalidateMigrationDigest(DB::connection());

            RefreshDatabaseState::$migrated = false;

            DB::beginTransaction();
        }
    }
}
