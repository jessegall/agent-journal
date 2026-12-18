<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\EndedContainerCleaner;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Drivers\SeenDocker;

#[EngineTest(EndedContainerCleaner::class)]
final class EndedContainerCleanerTest extends EngineTestCase
{
    public function test_a_container_whose_work_broke_off_goes_once_it_is_ended_for_a_while(): void
    {
        $docker = new SeenDocker();
        $cleaner = new EndedContainerCleaner($docker);
        $container = $this->startedIn($docker, true);

        $this->travel(30)->minutes();

        $cleaner();

        $this->assertSame([], $docker->removedContainers);

        $docker->endContainer($container->name);

        $cleaner();

        $this->assertSame([], $docker->removedContainers);

        $this->travel(6)->minutes();

        $cleaner();

        $this->assertSame([$container->id], $docker->removedContainers);
    }

    public function test_a_container_that_is_kept_on_purpose_stays_after_its_end(): void
    {
        $docker = new SeenDocker();
        $container = $this->startedIn($docker, false);

        $docker->endContainer($container->name);

        $this->travel(30)->minutes();

        new EndedContainerCleaner($docker)();

        $this->assertSame([], $docker->removedContainers);
    }

    public function test_a_probe_of_an_image_that_still_runs_after_minutes_goes_too(): void
    {
        $docker = new SeenDocker();
        $start = ContainerStart::shortLived('journal-toolkit-image', new EnvironmentVariableBag(), [])->asProbe()->asTemporary();
        $container = $docker->startContainer($start);

        new EndedContainerCleaner($docker)();

        $this->assertSame([], $docker->removedContainers);

        $this->travel(6)->minutes();

        new EndedContainerCleaner($docker)();

        $this->assertSame([$container->id], $docker->removedContainers);
    }

    /**
     * A running container, for one piece of work or kept.
     */
    private function startedIn(SeenDocker $docker, bool $isTemporary): Container
    {
        $start = ContainerStart::shortLived('journal-folder-copy', new EnvironmentVariableBag(), []);

        return $docker->startContainer($isTemporary ? $start->asTemporary() : $start);
    }
}
