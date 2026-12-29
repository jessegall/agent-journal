<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Migrations;

use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The releases of plugins that stood in the storage folder move to the releases folder.
 */
#[TestSubject('domain/Plugins/database/migrations/2027_02_16_002417_keep_plugin_releases_on_the_uploads_volume.php')]
final class ReleasesFolderMigrationTest extends EngineTestCase
{
    private string $root;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/releases-'.uniqid());
        $this->app->useStoragePath("{$this->root}/storage");
        config(['filesystems.disks.uploads.root' => "{$this->root}/volume", 'plugins' => null]);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_approved_release_is_still_there_after_the_update_also_with_the_plugins_off(): void
    {
        File::ensureDirectoryExists(storage_path('app/plugins/releases/aaa'));
        File::put(storage_path('app/plugins/releases/aaa/plugin.json'), 'approved');

        $migration = require base_path(
            'domain/Plugins/database/migrations/2027_02_16_002417_keep_plugin_releases_on_the_uploads_volume.php',
        );
        $migration->up();

        $this->assertSame('approved', File::get("{$this->root}/volume/plugin-releases/aaa/plugin.json"));
        $this->assertDirectoryDoesNotExist(storage_path('app/plugins/releases/aaa'));
    }
}
