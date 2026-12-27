<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Http\Controllers\PublishProjectBundleController;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Jobs\ForgetBundleFiles;
use Domain\Projects\Jobs\PlaceReturnedBundle;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishProjectBundleController::class)]
final class PublishProjectBundleControllerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_only_the_reader_confirms_the_exact_commit_of_the_returned_branch(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $path = $this->bundleAddress($bundle).'/published';

        $this->receiveBundle($bundle, 'returned bundle');

        $this->withExceptionHandling();

        $this->withToken(self::SOURCE_KEY)->postJson($path, ['commit' => self::COMMIT])->assertNotFound();
        $this->withToken(self::READER_KEY)->postJson($path, ['commit' => str_repeat('2', 40)])->assertConflict();

        $this->postJson($path, ['commit' => self::COMMIT])->assertNoContent();
        $this->postJson($path, ['commit' => self::COMMIT])->assertNoContent();

        $this->assertDatabaseHas('project_bundles', ['id' => $bundle->id, 'status' => BundleStatus::Published->value]);
    }

    public function test_a_run_cannot_confirm_placement_in_the_servers_repository(): void
    {
        Queue::fake([PlaceReturnedBundle::class]);
        $bundle = $this->branchBundle(BundleSource::ProjectReturn);
        $path = $this->bundleAddress($bundle).'/published';

        $this->receiveBundle($bundle, 'returned bundle');
        $this->withExceptionHandling();

        $this->withToken(self::READER_KEY)->postJson($path, ['commit' => self::COMMIT])->assertNotFound();
        $this->assertDatabaseHas('project_bundles', ['id' => $bundle->id, 'status' => BundleStatus::Ready->value]);
    }

    public function test_only_the_assigned_reader_can_acknowledge_private_files_and_the_server_removes_them(): void
    {
        $original = $this->branchBundle();
        $settings = ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['.env']]);
        $this->dispatch(new ChangeProjectCopyCommand($original->projectId, $settings));
        $data = OpenProjectBundleData::new(
            $original->sourceRunId,
            $original->readerRunId,
            'journal/private',
            BundleSource::Terminal,
        );
        $branch = $this->dispatch(new OpenProjectBundleCommand($original->projectId, $data));
        $filters = ProjectBundleFilters::forProject($branch->projectId)->only($branch->extrasBundleId->get());
        $private = $this->domain(ProjectsApi::class)->findBundles($filters)->sole();
        $archive = ".env\t".base64_encode("fixture\n")."\n";
        $manifest = $this->receiveBundle($private, $archive, false);
        $address = $this->bundleAddress($private);
        $this->withExceptionHandling();

        $this->withToken(self::SOURCE_KEY)->postJson($address.'/finish')->assertAccepted();
        $this->app->call([new CheckProjectBundle($private->projectId, $private->id), 'handle']);

        $this->withToken(self::SOURCE_KEY)->postJson($address.'/published', ['digest' => $manifest->digest])->assertNotFound();
        $this->withToken(self::READER_KEY)->postJson($address.'/published', ['digest' => str_repeat('0', 64)])->assertConflict();
        $this->postJson($address.'/published', ['digest' => $manifest->digest])->assertNoContent();
        $this->assertDatabaseHas('project_bundles', ['id' => $private->id, 'status' => BundleStatus::Published->value]);

        $files = $this->domain(BundleFiles::class);
        $folder = $files->openFolder($private->projectId, $private->id);
        $this->app->call([new ForgetBundleFiles($private->projectId, $private->id), 'handle']);

        $this->assertFalse(File::isDirectory($folder));
    }
}
