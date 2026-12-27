<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DiskSpaceReader;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DiskSpaceReader::class)]
final class DiskSpaceReaderTest extends EngineTestCase
{
    /**
     * What df printed for a folder of a Mac.
     */
    private const string REPORT = "Filesystem     1024-blocks      Used Available Capacity Mounted on\nmac              482797652 419068104  63729548      87% /files\n";

    private const string FULL_DISK = "Filesystem     1024-blocks      Used Available Capacity Mounted on\n/dev/vda1         41018376  41018376         0     100% /files\n";

    public function test_the_free_space_of_the_disk_under_a_folder_is_read_without_writing_in_it(): void
    {
        $docker = $this->dockerPrinting(self::REPORT);

        $space = new DiskSpaceReader($docker)->read(MountSource::of('/projects/atlas'));

        $this->assertSame([482797652 * 1024, 63729548 * 1024], [$space->totalBytes, $space->freeBytes]);
        $this->assertSame('/projects/atlas', $docker->startedContainers[0]->mounts[0]->source->get());
        $this->assertTrue($docker->startedContainers[0]->mounts[0]->isReadOnly);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_full_disk_has_no_free_space(): void
    {
        $space = new DiskSpaceReader($this->dockerPrinting(self::FULL_DISK))->read(MountSource::of('/projects/atlas'));

        $this->assertSame(0, $space->freeBytes);
    }

    public function test_a_folder_the_agents_docker_does_not_reach_is_not_measured(): void
    {
        $docker = $this->dockerPrinting(self::REPORT);

        $docker->missingSources = ['/Users/someone/atlas'];

        $this->expectExceptionObject(DiskUnreachable::of('/Users/someone/atlas'));

        new DiskSpaceReader($docker)->read(MountSource::of('/Users/someone/atlas'));
    }

    public function test_a_command_that_fails_measures_nothing(): void
    {
        $docker = $this->dockerPrinting('');

        $docker->exitCode = 1;

        $this->expectExceptionObject(DiskUnreachable::of('/projects/atlas'));

        new DiskSpaceReader($docker)->read(MountSource::of('/projects/atlas'));
    }

    public function test_a_disk_is_not_measured_when_the_image_that_measures_it_cannot_be_built(): void
    {
        $docker = $this->dockerPrinting(self::REPORT);

        $docker->brokenImages = ['journal-disk-space'];

        $this->expectExceptionObject(DiskUnreachable::of('/projects/atlas'));

        new DiskSpaceReader($docker)->read(MountSource::of('/projects/atlas'));
    }

    private function dockerPrinting(string $output): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = $output;

        return $docker;
    }
}
