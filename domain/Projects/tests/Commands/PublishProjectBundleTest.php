<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\PublishProjectBundle\PublishProjectBundleCommand;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\ForgetBundleFiles;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishProjectBundleCommand::class)]
final class PublishProjectBundleTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_a_receipt_waits_for_a_verified_return_bundle(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        Queue::fake([ForgetBundleFiles::class]);
        $command = new PublishProjectBundleCommand($bundle->projectId, $bundle->id, $bundle->readerRunId, self::COMMIT);

        $this->assertFalse($this->dispatch($command));

        $this->receiveBundle($bundle, 'a return branch');
        $files = $this->domain(BundleFiles::class);
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        $this->assertFileExists($files->pathOf($folder));

        $this->assertTrue($this->dispatch($command));
        $this->assertDatabaseHas('project_bundles', ['id' => $bundle->id, 'status' => BundleStatus::Published->value]);
        Queue::assertPushed(ForgetBundleFiles::class);

        $this->app->call([new ForgetBundleFiles($bundle->projectId, $bundle->id), 'handle']);

        $this->assertFalse(File::isDirectory($folder));
    }
}
