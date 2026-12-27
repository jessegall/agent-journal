<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\PublishProjectBundle\PublishProjectBundleCommand;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Tests\Support\SeedsBundles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishProjectBundleCommand::class)]
final class PublishProjectBundleTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_a_receipt_waits_for_a_verified_return_bundle(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $command = new PublishProjectBundleCommand($bundle->projectId, $bundle->id, $bundle->readerRunId, self::COMMIT);

        $this->assertFalse($this->dispatch($command));

        $this->receiveBundle($bundle, 'a return branch');

        $this->assertTrue($this->dispatch($command));
        $this->assertDatabaseHas('project_bundles', ['id' => $bundle->id, 'status' => BundleStatus::Published->value]);
    }
}
