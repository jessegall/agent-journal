<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Some;
use Domain\Projects\Commands\FinishBundleUpload\FinishBundleUploadCommand;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\File;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckProjectBundle::class)]
final class CheckProjectBundleTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_it_removes_uploaded_parts_after_checking_and_keeps_only_the_ready_bundle(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $this->receiveBundle($bundle, 'bundle from the selected branch', false);
        $files = $this->domain(BundleFiles::class);
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        File::put("{$folder}/part-1", 'another checked part');
        $this->recordCheckContainer();
        $this->dispatch(new FinishBundleUploadCommand($bundle->projectId, $bundle->id, $bundle->sourceRunId));

        $this->app->call([new CheckProjectBundle($bundle->projectId, $bundle->id), 'handle']);

        $this->assertFileExists($files->pathOf($folder));
        $this->assertFileDoesNotExist("{$folder}/received.bundle");
        $this->assertFileDoesNotExist("{$folder}/part-0");
        $this->assertFileDoesNotExist("{$folder}/part-1");
        $this->assertDatabaseHas('project_bundles', [
            'id' => $bundle->id,
            'status' => BundleStatus::Ready->value,
        ]);
    }

    /**
     * Replays the branch check from its recorded container result.
     */
    private function recordCheckContainer(): void
    {
        $record = File::get(base_path('tests/Recordings/Docker/project-branch-bundles.json'));
        $scenarios = json_decode($record, true, flags: JSON_THROW_ON_ERROR);
        $docker = new SeenDocker(new Some($this->checkStart($scenarios, ?)));
        $docker->containerOutputs = [$scenarios['check-branch']['output']];
        $docker->containerExitCodes = [$scenarios['check-branch']['exit']];

        $this->app->instance(DockerService::class, $docker);
    }

    /**
     * Writes the recorded Git bundle at the path mounted for the check.
     *
     * @param  array<string, array{target: string, readOnly: bool, file?: string, output: string, exit: int}>  $scenarios
     * @param  ContainerStart  $start
     */
    private function checkStart(array $scenarios, ContainerStart $start): void
    {
        $scenario = $scenarios['check-branch'];
        $mount = array_find($start->mounts, static fn (Mount $item): bool => $item->target === $scenario['target']);

        $this->assertInstanceOf(Mount::class, $mount);
        $this->assertTrue($mount->isReadOnly);

        $output = array_find($start->mounts, static fn (Mount $item): bool => $item->target === '/out');

        $this->assertInstanceOf(Mount::class, $output);

        File::put($output->source->get().'/history.bundle', $scenario['file']);
    }
}
