<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenProjectBundleCommand::class)]
final class OpenProjectBundleTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_the_users_server_bundle_schedules_packing_with_its_source_and_reader(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $bundle = $this->branchBundle(BundleSource::Server);

        $this->assertSame(BundleStatus::Waiting, $bundle->status);
        $this->assertNotSame($bundle->sourceRunId, $bundle->readerRunId);
        Queue::assertPushed(PackProjectBundle::class, static fn (PackProjectBundle $job): bool => $job->bundleId === $bundle->id);
    }

    public function test_a_journal_owner_cannot_open_another_users_project_bundle(): void
    {
        $bundle = $this->branchBundle();

        $this->actingOwner();

        $data = OpenProjectBundleData::new($bundle->sourceRunId, $bundle->readerRunId, $bundle->branch, BundleSource::Terminal);

        $this->expectException(ProjectRefused::class);

        $this->dispatch(new OpenProjectBundleCommand($bundle->projectId, $data));
    }
}
