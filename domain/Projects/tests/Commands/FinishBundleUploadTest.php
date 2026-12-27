<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\FinishBundleUpload\FinishBundleUploadCommand;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishBundleUploadCommand::class)]
final class FinishBundleUploadTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_the_source_can_only_finish_when_it_has_uploaded_a_bundle_or_confirmed_a_known_commit(): void
    {
        $bundle = $this->branchBundle();

        Queue::fake([CheckProjectBundle::class]);

        $command = new FinishBundleUploadCommand($bundle->projectId, $bundle->id, $bundle->sourceRunId);

        $this->assertFalse($this->dispatch($command));
        Queue::assertNothingPushed();

        $this->receiveBundle($bundle, 'bundle bytes', false);

        $this->assertTrue($this->dispatch($command));
        $this->assertDatabaseHas('project_bundles', ['id' => $bundle->id, 'status' => BundleStatus::Checking->value]);
    }
}
