<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Data\MountConfigData;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Support\WorktreeLayout;

#[Tests(WorktreeLayout::class)]
final class WorktreeLayoutTest extends EngineTestCase
{
    public function test_a_project_in_a_volume_shares_the_git_folder_of_its_volume(): void
    {
        [$worktree, $common] = WorktreeLayout::mountsOf('journal-project-1', 'journal-copy-2', 's2', false);
        $configured = MountConfigData::fromMount($common)->toArray();

        $this->assertEquals(new Mount('journal-copy-2', '/projects/worktrees/s2', false), $worktree);

        $this->assertSame([
            'journal-project-1',
            WorktreeLayout::COMMON_FOLDER,
        ], [
            $configured['Source'],
            $configured['Target'],
        ]);

        $this->assertEquals(['Subpath' => '.git', 'NoCopy' => true], $configured['VolumeOptions']);
    }

    public function test_a_project_folder_of_the_machine_shares_its_git_folder(): void
    {
        [, $common] = WorktreeLayout::mountsOf('/projects/atlas', 'journal-copy-2', 's2', true);

        $this->assertEquals(new Mount('/projects/atlas/.git', WorktreeLayout::COMMON_FOLDER, true), $common);
    }
}
