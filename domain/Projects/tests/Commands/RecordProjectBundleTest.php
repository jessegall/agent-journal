<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\PlaceReturnedBundle;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordProjectBundleCommand::class)]
final class RecordProjectBundleTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_a_failed_preparation_records_a_refusal_without_publishing_a_download(): void
    {
        $bundle = $this->branchBundle();
        $command = new RecordProjectBundleCommand($bundle->projectId, $bundle->id);

        $result = $this->dispatch($command);

        $this->assertSame(BundleStatus::Refused, $result->status);
        $this->assertTrue($result->manifest->isEmpty());
    }

    public function test_a_project_return_queues_placement_even_when_its_reader_is_on_a_machine(): void
    {
        Queue::fake([PlaceReturnedBundle::class]);
        $bundle = $this->branchBundle(BundleSource::ProjectReturn);

        $this->receiveBundle($bundle, 'a return branch');

        Queue::assertPushed(PlaceReturnedBundle::class, static fn (PlaceReturnedBundle $job): bool => $job->projectId === $bundle->projectId && $job->bundleId === $bundle->id);
    }
}
