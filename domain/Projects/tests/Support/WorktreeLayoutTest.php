<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Data\MountConfigData;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Support\WorktreeLayout;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorktreeLayout::class)]
final class WorktreeLayoutTest extends EngineTestCase
{
    public function test_a_project_in_a_volume_shares_the_git_folder_of_its_volume(): void
    {
        [$worktree, $common] = WorktreeLayout::mountsOf(
            MountSource::of('journal-project-1'),
            'journal-copy-2',
            's2',
            false,
        );

        $configured = MountConfigData::fromMount($common)->toArray();

        $this->assertEquals(Mount::writable('journal-copy-2', '/projects/worktrees/s2'), $worktree);

        $this->assertSame(['journal-project-1', WorktreeLayout::COMMON_FOLDER], [
            $configured['Source'],
            $configured['Target'],
        ]);

        $this->assertEquals([
            'Subpath' => '.git',
            'NoCopy' => true,
        ], $configured['VolumeOptions']);
    }

    public function test_a_project_folder_of_the_machine_shares_its_git_folder(): void
    {
        [, $common] = WorktreeLayout::mountsOf(MountSource::of('/projects/atlas'), 'journal-copy-2', 's2', true);

        $configured = MountConfigData::fromMount($common)->toArray();

        $this->assertStringStartsWith('journal-folder-', $configured['Source']);
        $this->assertTrue($configured['ReadOnly']);

        $this->assertEquals([
            'Subpath' => '.git',
            'NoCopy' => true,
            'DriverConfig' => [
                'Options' => [
                    'type' => 'none',
                    'o' => 'bind',
                    'device' => '/projects/atlas',
                ],
            ],
        ], $configured['VolumeOptions']);
    }

    public function test_the_git_folder_of_a_folder_stays_that_one_when_its_worktree_is_changed(): void
    {
        $folder = GitFolder::worktree(
            MountSource::of('/projects/atlas'),
            'journal-copy-2',
            's2',
            'journal/1/s2',
        )->writable();

        $this->assertEquals(
            WorktreeLayout::mountsOf(MountSource::of('/projects/atlas'), 'journal-copy-2', 's2', false),
            $folder->mounts,
        );
    }
}
