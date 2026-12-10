<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Enums\MountType;
use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Dtos\ProjectMountConfiguration;
use Tests\Deprecated\TestCase;

/**
 * A project worked in directly is its export at its folder under /projects, read-only when asked, with an empty
 * read-only mask over its .journal folder; a linked worktree is that checkout at the folder and at its machine path,
 * with the repository's .git at its machine path. The agent's commands start in the project's folder.
 */
final class ProjectMountsTest extends TestCase
{
    public function test_the_export_is_mounted_at_its_folder_with_its_journal_folder_masked(): void
    {
        $export = new ProjectExport('orchard', '/srv/orchard', '/srv/journal/project-exports/orchard');
        $mounts = new ProjectMountConfiguration('01m7y41pesrb3jvbxmhd5ssfer', $export, '/projects/orchard', isWritable: false);

        $this->assertSame('/projects/orchard', $mounts->workingFolder());
        $this->assertEquals(
            [
                new Mount('/srv/journal/project-exports/orchard', '/projects/orchard', true),
                new Mount('', '/projects/orchard/.journal', true, MountType::Tmpfs),
            ],
            $mounts->mounts(),
        );
    }

    public function test_a_mount_knows_its_report_from_docker(): void
    {
        $bind = new Mount('/srv/orchard', '/projects/orchard', true);

        $this->assertTrue($bind->isReportedAs(['Type' => 'bind', 'Source' => '/srv/orchard', 'Destination' => '/projects/orchard', 'RW' => false]));
        $this->assertFalse($bind->isReportedAs(['Type' => 'bind', 'Source' => '/srv/orchard', 'Destination' => '/projects/orchard', 'RW' => true]));
        $this->assertTrue(new Mount('home', '/home/agent', false)->isReportedAs(['Type' => 'volume', 'Name' => 'home', 'Destination' => '/home/agent', 'RW' => true]));
    }

    public function test_a_volume_is_not_a_bind_docker_reports_beside_it(): void
    {
        $home = new Mount('home', '/home/agent', false, MountType::Volume);
        $bind = ['Type' => 'bind', 'Source' => '/srv/orchard', 'Destination' => '/projects/orchard', 'RW' => false];

        $this->assertFalse($home->isReportedAs($bind));
    }

    public function test_a_linked_worktree_is_mounted_at_its_folder_and_machine_path_with_the_journal_folder_masked_and_the_repository_git(): void
    {
        $export = new ProjectExport('orchard', '/srv/orchard', '/srv/journal/project-exports/orchard');
        $checkout = '.journal/worktrees/environment-1/agent-1';
        $mounts = new ProjectMountConfiguration('01m7y41pesrb3jvbxmhd5ssfer', $export, '/projects/orchard', isWritable: true)
            ->inCheckout($checkout);

        $this->assertSame('/projects/orchard', $mounts->workingFolder());
        $this->assertEquals(
            [
                new Mount("/srv/journal/project-exports/orchard/{$checkout}", '/projects/orchard', false),
                new Mount('', '/projects/orchard/.journal', true, MountType::Tmpfs),
                new Mount("/srv/journal/project-exports/orchard/{$checkout}", "/srv/orchard/{$checkout}", false),
                new Mount('', "/srv/orchard/{$checkout}/.journal", true, MountType::Tmpfs),
                new Mount('/srv/journal/project-exports/orchard/.git', '/srv/orchard/.git', false),
            ],
            $mounts->mounts(),
        );
    }
}
