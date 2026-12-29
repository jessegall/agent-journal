<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Support\KeptDockerDisk;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MeasureDockerDisk::class)]
final class MeasureDockerDiskTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_it_keeps_the_space_of_the_disk_and_none_once_the_disk_cannot_be_read(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();

        $this->app->call(new MeasureDockerDisk()->handle(...));

        $this->assertSame(44040192 * 1024, $this->app->make(KeptDockerDisk::class)->last()->get()->freeBytes);

        $docker->exitCode = 1;

        $this->app->call(new MeasureDockerDisk()->handle(...));

        $this->assertTrue($this->app->make(KeptDockerDisk::class)->last()->isEmpty());
    }
}
