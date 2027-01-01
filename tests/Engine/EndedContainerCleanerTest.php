<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\EndedContainerCleaner;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\ReachableDocker;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Settings\Contracts\InstallationId;
use Illuminate\Contracts\Cache\Repository;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndedContainerCleaner::class)]
final class EndedContainerCleanerTest extends EngineTestCase
{
    public function test_a_container_whose_work_broke_off_goes_once_it_is_ended_for_a_while(): void
    {
        $docker = new SeenDocker();
        $cleaner = $this->cleanerOf($docker);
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

    public function test_a_container_that_cannot_be_removed_holds_up_none_of_the_others(): void
    {
        $docker = new SeenDocker();
        $first = $this->startedIn($docker, true);
        $second = $this->agentContainerIn($docker, 'journal-agent-1');

        $docker->containersInUse = [$first->id];

        $docker->endContainer($first->name);
        $docker->endContainer($second->name);

        $this->cleanAfterWaiting($docker);

        $this->assertSame([$second->id], $docker->removedContainers);
    }

    public function test_a_container_that_is_kept_on_purpose_stays_after_its_end(): void
    {
        $docker = new SeenDocker();
        $container = $this->startedIn($docker, false);

        $docker->endContainer($container->name);

        $this->cleanAfterWaiting($docker);

        $this->assertSame([], $docker->removedContainers);
    }

    public function test_a_probe_of_an_image_that_still_runs_after_minutes_goes_too(): void
    {
        $docker = new SeenDocker();
        $start = ContainerStart::shortLived('journal-toolkit-image', new EnvironmentVariableBag(), [])->asProbe()->asTemporary();
        $container = $docker->startContainer($start);

        $this->cleanerOf($docker)();

        $this->assertSame([], $docker->removedContainers);

        $this->travel(6)->minutes();

        $this->cleanerOf($docker)();

        $this->assertSame([$container->id], $docker->removedContainers);
    }

    public function test_the_ended_container_of_an_agent_goes_and_a_running_one_stays(): void
    {
        $docker = new SeenDocker();
        $ended = $this->agentContainerIn($docker, 'journal-agent-1');
        $running = $this->agentContainerIn($docker, 'journal-agent-2');

        $docker->endContainer($ended->name);

        $this->cleanAfterWaiting($docker);

        $this->assertSame([$ended->id], $docker->removedContainers);
        $this->assertTrue($docker->inspectNamed($running->name)->isDefined());
    }

    public function test_a_container_of_another_owner_stays_however_it_looks(): void
    {
        $docker = new SeenDocker();
        $foreign = $docker->startContainer(new ContainerStart('sha256:5a37d0', 'sad_mahavira', ['apt-get']));
        $elsewhere = $this->temporaryIn($docker, 'journal-folder-copy-1', VolumeLabel::markOf('another'));
        $unnamed = $this->temporaryIn($docker, 'node-1', []);

        $docker->endContainer($foreign->name);
        $docker->endContainer($elsewhere->name);
        $docker->endContainer($unnamed->name);

        $this->cleanAfterWaiting($docker);

        $this->assertSame([], $docker->removedContainers);
    }

    public function test_a_container_with_the_label_of_this_installation_goes_whatever_its_name(): void
    {
        $docker = new SeenDocker();
        $mark = VolumeLabel::markOf($this->app->make(InstallationId::class)->value());
        $own = $this->temporaryIn($docker, 'node-1', $mark);

        $docker->endContainer($own->name);

        $this->cleanAfterWaiting($docker);

        $this->assertSame([$own->id], $docker->removedContainers);
    }

    public function test_a_round_lists_the_containers_once_and_inspects_none_however_many_ended(): void
    {
        $docker = new SeenDocker();

        foreach (range(1, 40) as $number) {
            $docker->endContainer($this->agentContainerIn($docker, "journal-agent-{$number}")->name);
        }

        $docker->inspectionCount = 0;

        $this->cleanAfterWaiting($docker);

        $this->assertCount(40, $docker->removedContainers);
        $this->assertSame([2, 0], [$docker->containerListings, $docker->inspectionCount]);
    }

    /**
     * One round that sees what ended, and one after the waiting time.
     */
    private function cleanAfterWaiting(SeenDocker $docker): void
    {
        $this->cleanerOf($docker)();

        $this->travel(6)->minutes();

        $this->cleanerOf($docker)();
    }

    /**
     * The cleaner of the Docker.
     */
    private function cleanerOf(DockerService $docker): EndedContainerCleaner
    {
        $cache = $this->app->make(Repository::class);

        $reachable = $this->app->make(ReachableDocker::class);

        $journal = $this->app->make(Journal::class);
        $installation = $this->app->make(InstallationId::class);

        return new EndedContainerCleaner($docker, $journal, $cache, $reachable, $installation);
    }

    /**
     * A running container of an agent.
     */
    private function agentContainerIn(SeenDocker $docker, string $name): Container
    {
        $labels = [ContainerStart::ACTOR_LABEL => 'actor-1'];

        return $docker->startContainer(new ContainerStart('journal-agent', $name, [], labels: $labels));
    }

    /**
     * A running container for one piece of work, under the name and the labels.
     *
     * @param  SeenDocker  $docker
     * @param  string  $name
     * @param  array<string, string>  $labels
     * @return Container
     */
    private function temporaryIn(SeenDocker $docker, string $name, array $labels): Container
    {
        $start = new ContainerStart('node', $name, [], labels: $labels);

        return $docker->startContainer($start->asTemporary());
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
