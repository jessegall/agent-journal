<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Projects\ScratchVolumeResolver;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Support\ProjectDockerFolder;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsWhileDockerIsAway;

#[TestSubject(InspectInstallationStorage::class)]
final class InspectInstallationStorageTest extends EngineTestCase
{
    use RunsWhileDockerIsAway;
    use SeedsAccounts;
    use SeedsStorage;

    private const string EVERY_HALF_HOUR = '*/30 * * * *';

    public function test_each_unused_volume_is_written_down_with_why_and_none_is_touched(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('/projects/atlas');
        $known = $this->volumeStorage($project);
        $changed = $this->volumeStorage($project);

        $docker->volumes = [
            $this->volumeOfInstallation($known->location, [
                'journal.storage' => $known->id,
                'journal.generation' => $known->generation,
            ]),
            $this->volumeOfInstallation($changed->location, ['journal.storage' => 'another']),
            $this->volumeOfInstallation('journal-left'),
            new VolumeInspection('journal-elsewhere', '2026-12-09T09:24:16Z', ['journal.installation' => 'another']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertEquals([
            $changed->location => VolumeFault::WrongLabels,
            $known->location => VolumeFault::LeftAfterWork,
            'journal-left' => VolumeFault::NotRecorded,
            'journal-elsewhere' => VolumeFault::OtherJournal,
        ], $faults);

        $this->assertCount(4, $docker->volumes);
    }

    public function test_the_docker_of_an_unknown_folder_is_written_down_and_that_of_a_known_one_is_not(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $storage = $this->volumeStorage($this->projectIn('/projects/atlas'));
        $ofOwn = ProjectDockerFolder::volumeNameOf($storage->id, $storage->generation);
        $ofGone = ProjectDockerFolder::volumeNameOf('01ma1bqtp9066b25ywbm0cm56e', '01ma1bqtp9066b25ywbm0cm56d');

        $docker->volumes = [
            new VolumeInspection($ofOwn, '2026-12-09T09:24:16Z', []),
            new VolumeInspection($ofGone, '2026-12-09T09:24:16Z', []),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->get()->pluck('fault', 'name')->all();

        $this->assertEquals([$ofGone => VolumeFault::OtherJournal], $faults);
    }

    public function test_the_inspection_runs_by_itself_every_half_hour(): void
    {
        $events = new Collection($this->app->make(Schedule::class)->events());

        $inspection = $events->sole(
            static fn (Event $event): bool => $event->description === InspectInstallationStorage::class,
        );

        $this->assertSame(self::EVERY_HALF_HOUR, $inspection->expression);
    }

    public function test_the_job_waits_while_nothing_answers_at_docker_and_then_inspects(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $docker->volumes = [$this->volumeOfInstallation('journal-left')];

        $waiting = $this->leftInLineBy(new InspectInstallationStorage());

        $this->app->instance(DockerService::class, $docker);
        $this->app->make(Dispatcher::class)->dispatchNow($waiting);

        $this->assertDatabaseCount('unused_volumes', 1);
    }

    public function test_a_volume_that_is_gone_is_forgotten(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();

        $docker->volumes = [$this->volumeOfInstallation('journal-left')];

        $this->inspection();

        $docker->volumes = [];

        $this->inspection();

        $this->assertDatabaseCount('unused_volumes', 0);
    }

    public function test_a_restore_test_left_behind_can_be_made_again_and_storage_in_use_is_not_unused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->volumes = [
            ...$docker->volumes,
            $this->volumeOfInstallation('journal-restore-test', ['journal.purpose' => 'restore-test']),
            $this->volumeOfInstallation('journal-disk-probe', ['journal.purpose' => 'disk-probe']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertSame(VolumeFault::LeftAfterWork, $faults['journal-restore-test']);
        $this->assertArrayNotHasKey($copy->location, $faults);
        $this->assertArrayNotHasKey('journal-disk-probe', $faults);
    }

    public function test_the_clean_copies_of_a_repository_are_unused_once_the_repository_is_gone(): void
    {
        $this->actor();

        $storage = $this->readyProject()->allStorages()->sole();
        $docker = $this->agentsDocker();
        $cleanCopies = ['journal.purpose' => 'clean-copies'];

        $docker->volumes = [
            $this->volumeOfInstallation('journal-clean', [...$cleanCopies, 'journal.storage' => $storage->id]),
            $this->volumeOfInstallation('journal-clean-gone', [...$cleanCopies, 'journal.storage' => 'gone']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->get()->pluck('fault', 'name')->all();

        $this->assertEquals(['journal-clean-gone' => VolumeFault::LeftAfterWork], $faults);
    }

    public function test_the_folder_an_agent_keeps_its_files_in_is_unused_once_the_agent_is_deleted(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $actor = $this->agentActor();
        $name = $this->app->make(ScratchVolumeResolver::class)->volumeOf($actor->actorId());
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($actor->actorId()))->sole();

        $this->inspection();
        $this->assertDatabaseCount('unused_volumes', 0);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->inspection();

        $volume = UnusedVolume::query()->sole();
        $agentName = $this->app->make(ActorNameReader::class)->nameOf($actor->actorId());

        $this->assertSame($name, $volume->name);
        $this->assertSame(VolumeFault::AgentDeleted, $volume->fault);
        $this->assertSame(__('projects.unknown_volume.agent_label', ['name' => $agentName]), $volume->label());
        $this->assertCount(1, $docker->volumes);
    }

    public function test_the_temporary_folder_of_an_agent_can_go_once_the_agent_is_deleted(): void
    {
        $this->actor();

        $this->agentsDocker();

        $actor = $this->agentActor();
        $name = $this->app->make(ScratchVolumeResolver::class)->temporaryVolumeOf($actor->actorId());
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($actor->actorId()))->sole();

        $this->inspection();
        $this->assertDatabaseCount('unused_volumes', 0);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->inspection();

        $volume = UnusedVolume::query()->sole();

        $this->assertSame($name, $volume->name);
        $this->assertSame(VolumeFault::LeftAfterWork, $volume->fault);
    }

    private function inspection(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectInstallationStorage());
    }
}
