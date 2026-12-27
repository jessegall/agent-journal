<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\Support\BundleGitRunner;
use Illuminate\Support\Facades\File;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BundleGitRunner::class)]
final class BundleGitRunnerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_the_transfer_container_packs_read_only_and_checks_the_same_file_before_publication(): void
    {
        $bundle = $this->branchBundle();

        $this->receiveBundle($bundle, 'a received branch');

        $filters = ProjectBundleFilters::forProject($bundle->projectId)->only($bundle->id);
        $received = $this->domain(ProjectsApi::class)->findBundles($filters)->first();

        $this->assertNotNull($received);

        $this->replayContainers();

        $git = $this->domain(BundleGitRunner::class);
        $source = GitFolder::plain(MountSource::of('atlas-volume'));

        $checked = $git->inspect($received)->get();

        $this->assertTrue($git->accept($received, $source));

        $packed = $git->pack($bundle, $source)->get();

        $this->assertSame(self::COMMIT, $packed->commit);
        $this->assertSame(self::COMMIT, $checked->commit);
    }

    /**
     * Replays the three bundle commands while checking which files each container is allowed to see.
     */
    private function replayContainers(): void
    {
        $record = File::get(base_path('tests/Recordings/Docker/project-branch-bundles.json'));
        $scenarios = json_decode($record, true, flags: JSON_THROW_ON_ERROR);
        $docker = new SeenDocker(new Some($this->replayStart($scenarios, ?)));
        $ordered = [$scenarios['check-branch'], $scenarios['accept-branch'], $scenarios['pack-branch']];
        $docker->containerOutputs = array_column($ordered, 'output');
        $docker->containerExitCodes = array_column($ordered, 'exit');

        $this->app->instance(DockerService::class, $docker);
    }

    /**
     * Supplies a recorded file after verifying the container's mount permissions.
     *
     * @param  array<string, array{target: string, readOnly: bool, file?: string}>  $scenarios
     * @param  ContainerStart  $start
     */
    private function replayStart(array $scenarios, ContainerStart $start): void
    {
        $mode = $start->environment->valueOf('MODE')->get();
        $scenario = $scenarios[$mode];
        $mount = array_find($start->mounts, static fn (Mount $item): bool => $item->target === $scenario['target']);

        $this->assertSame('journal-file-transfer', $start->image);
        $this->assertTrue($start->isOffline);
        $this->assertSame('journal/agent', $start->environment->valueOf('BRANCH')->get());
        $this->assertInstanceOf(Mount::class, $mount);
        $this->assertSame($scenario['readOnly'], $mount->isReadOnly);

        if ($mode === 'pack-branch') {
            $this->assertTrue($start->mounts[0]->isReadOnly);
        }

        if ($mode === 'pack-branch') {
            File::put($mount->source->get().'/history.bundle', $scenario['file']);
        } elseif ($mode === 'check-branch') {
            $output = array_find($start->mounts, static fn (Mount $item): bool => $item->target === '/out');

            $this->assertInstanceOf(Mount::class, $output);

            File::put($output->source->get().'/history.bundle', $scenario['file']);
        }
    }
}
