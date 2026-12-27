<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Drivers\Codex\RelayDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Commands\ReceiveBundlePart\ReceiveBundlePartCommand;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Resources\ProjectBundleResource;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Creates a branch transfer with two distinct signed runs.
 */
trait SeedsBundles
{
    use SeedsInbox;

    private const string SOURCE_KEY = 'branch-source-key';

    private const string READER_KEY = 'branch-reader-key';

    private const string COMMIT = '1111111111111111111111111111111111111111';

    /**
     * The branch transfer created through the project command for the source and reader.
     */
    protected function branchBundle(BundleSource $source = BundleSource::Terminal): ProjectBundleResource
    {
        $actor = $this->actor();
        $inbox = $this->openInbox('Branch source', $actor);
        $receivingInbox = $this->openInbox('Branch reader', $actor);
        $projectData = CreateProjectData::new(name: 'Atlas', folder: '/projects/atlas');
        $project = $this->dispatch(new CreateProjectCommand($projectData));
        $sourceHash = DriverRun::hashOf(self::SOURCE_KEY);
        $readerHash = DriverRun::hashOf(self::READER_KEY);

        $sourceRun = $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(), $inbox->id, $sourceHash, RelayDriver::class, DriverRunType::Terminal,
        ));

        $readerRun = $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(), $receivingInbox->id, $readerHash, RelayDriver::class, DriverRunType::Terminal,
        ));

        $data = OpenProjectBundleData::new($sourceRun->id, $readerRun->id, 'journal/agent', $source);

        return $this->dispatch(new OpenProjectBundleCommand($project->id, $data));
    }

    /**
     * Gives the transfer a private folder that this test can remove afterwards.
     */
    protected function isolateBundles(): BundleFiles
    {
        $folder = sys_get_temp_dir().'/test-project-bundles-'.Str::random(8);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        config(['projects.bundles_folder' => $folder]);

        return $this->domain(BundleFiles::class);
    }

    /**
     * Records the arrival of the fixture file and optionally its verification.
     */
    protected function receiveBundle(ProjectBundleResource $bundle, string $bytes, bool $isReady = true): BundleManifestData
    {
        $files = $this->isolateBundles();
        $digest = hash('sha256', $bytes);
        $manifest = BundleManifestData::validateAndCreate(['bytes' => strlen($bytes), 'digest' => $digest]);

        $this->dispatch(new ReceiveBundlePartCommand(
            $bundle->projectId, $bundle->id, $bundle->sourceRunId, $manifest, 0, $digest, $bytes,
        ));

        if ($isReady) {
            $folder = $files->openFolder($bundle->projectId, $bundle->id);
            $assembled = $files->assemble($folder, $manifest)->get();

            File::copy($assembled, $files->pathOf($folder));

            $packed = new Some(new PackedBundle(self::COMMIT, $manifest));

            $this->dispatch(new RecordProjectBundleCommand($bundle->projectId, $bundle->id, $packed));
        }

        return $manifest;
    }

    /**
     * The bundle endpoint common to its individual parts and receipts.
     */
    protected function bundleAddress(ProjectBundleResource $bundle): string
    {
        return "/projects/bundles/{$bundle->projectId}/{$bundle->id}";
    }
}
