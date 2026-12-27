<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use Domain\Projects\Support\KnownProjectFolders;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KnownProjectFolders::class)]
final class KnownProjectFoldersTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_a_linked_folder_and_the_folders_in_a_container_are_projects(): void
    {
        $this->actor();

        $containerFolders = ['/projects/current', '/projects/worktrees/*'];
        $folders = $this->app->make(KnownProjectFolders::class);

        $this->assertSame($containerFolders, $folders->folders());

        $project = $this->readyProject();

        $this->linkProject($project);

        $linked = $project->fresh()->linkedFolder()->get();

        $this->assertSame([...$containerFolders, $linked], $folders->folders());
    }
}
