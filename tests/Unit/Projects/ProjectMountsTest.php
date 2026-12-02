<?php

declare(strict_types=1);

namespace Tests\Unit\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Docker\Enums\MountType;
use App\Docker\Values\Mount;
use App\Projects\Values\ProjectExport;
use App\Projects\Values\ProjectMounts;
use Tests\TestCase;

/**
 * A project worked in directly is its export at its folder under /projects, read-only when asked, with an empty
 * read-only mask over its .journal folder, and the agent's commands start in that folder.
 */
final class ProjectMountsTest extends TestCase
{
    public function test_the_export_is_mounted_at_its_folder_with_its_journal_folder_masked(): void
    {
        $export = new ProjectExport('orchard', '/srv/orchard', '/srv/journal/project-exports/orchard');
        $mounts = new ProjectMounts('01m7y41pesrb3jvbxmhd5ssfer', $export, '/projects/orchard', ProjectAccess::ReadOnly);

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
}
