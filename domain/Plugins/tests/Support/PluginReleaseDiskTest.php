<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Support\PluginReleaseDisk;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(PluginReleaseDisk::class)]
final class PluginReleaseDiskTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    public function test_a_copy_that_was_never_kept_goes_after_an_hour_and_a_release_stays(): void
    {
        $releases = storage_path('framework/testing/releases');

        config(['plugins.releases_folder' => $releases]);

        $kept = $this->leftFolder("{$releases}/", 86_400);

        $this->assertLeftFoldersGo("{$releases}/staging", 3_600);
        $this->assertDirectoryExists($kept);
    }
}
