<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use Domain\Plugins\Support\LinkedFolderSnapshotter;
use Illuminate\Support\Facades\Log;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedFolderSnapshotter::class)]
final class LinkedFolderSnapshotterTest extends EngineTestCase
{
    public function test_files_that_cannot_be_used_leave_the_run_and_the_reason_in_the_system_log(): void
    {
        $log = Log::spy();
        $docker = new SeenDocker();
        $docker->containerOutputs = ["result\tunavailable\ttoo large\n"];

        $this->app->instance(DockerService::class, $docker);
        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $snapshot = $this->app->make(LinkedFolderSnapshotter::class)->snapshotFor('run-1');

        $this->assertFalse($snapshot->isCaptured());

        $log->shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $context['run'] === 'run-1'
                && $context['lastLine'] === "result\tunavailable\ttoo large",
        );
    }
}
