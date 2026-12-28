<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ReturnToolkitBuild\ReturnToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Tests\Support\ToolkitAttemptTestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ReturnToolkitBuildCommand::class)]
final class ReturnToolkitBuildTest extends ToolkitAttemptTestCase
{
    public function test_a_build_that_met_another_goes_back_in_the_queue_and_is_taken_up_a_little_later(): void
    {
        Queue::fake();

        $this->claim($this->build, 'secret-1');
        $this->returnAs('secret-1');

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame(0, $build->recoveries);

        Queue::assertPushed(
            RunToolkitBuild::class,
            static fn (RunToolkitBuild $job): bool => $job->version === $build->version && $job->delay > 0,
        );

        $this->claim($this->build, 'secret-2');

        $this->assertSame(2, $this->build->refresh()->active_attempt->get());
    }

    public function test_a_worker_that_does_not_hold_the_attempt_changes_nothing(): void
    {
        Queue::fake();

        $this->claim($this->build, 'secret-1');
        $this->returnAs('secret-2');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        Queue::assertNotPushed(RunToolkitBuild::class);
    }

    /**
     * Gives the first attempt back as the worker with the secret.
     */
    private function returnAs(string $secret): void
    {
        $this->dispatch(new ReturnToolkitBuildCommand($this->build->id, 1, $this->workerWith($secret)));
    }
}
