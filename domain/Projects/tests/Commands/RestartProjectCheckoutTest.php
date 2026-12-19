<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\RestartProjectCheckout\RestartProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutRestarted;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(RestartProjectCheckoutCommand::class)]
final class RestartProjectCheckoutTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_failed_checkout_is_prepared_again_in_its_own_storage_and_is_ready_once_git_works(): void
    {
        $project = $this->projectOfActor();
        $checkout = $this->checkoutThatEndedWith($project, exitCode: 5);

        $this->recordEvents();
        $this->dispatch(new RestartProjectCheckoutCommand($project->id, $checkout->id));
        $this->assertRaised(ProjectCheckoutRestarted::class);

        $again = $checkout->fresh();

        $this->assertSame(ProjectCheckoutStatus::Preparing, $again->status);
        $this->assertSame($checkout->storage_id, $again->storage_id);
        $this->assertNotSame($checkout->operation_id, $again->operation_id);

        Bus::assertDispatched(
            PrepareProjectCheckout::class,
            static fn (PrepareProjectCheckout $job): bool => $job->operationId === $again->operation_id,
        );

        $this->runWorkOf($project, $again, exitCode: 0);

        $this->assertSame(ProjectCheckoutStatus::Ready, $again->fresh()->status);
    }

    public function test_a_checkout_that_fails_again_gives_its_new_reason(): void
    {
        $project = $this->projectOfActor();
        $checkout = $this->checkoutThatEndedWith($project, exitCode: 5);

        $this->dispatch(new RestartProjectCheckoutCommand($project->id, $checkout->id));
        $this->runWorkOf($project, $checkout->fresh(), exitCode: 4);

        $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->fresh()->status);
        $this->assertSame(ProjectRefused::emptyRepository()->getMessage(), $checkout->fresh()->failureReason()->get());
    }

    public function test_a_checkout_that_is_ready_is_not_prepared_again(): void
    {
        $project = $this->projectOfActor();
        $checkout = $this->checkoutThatEndedWith($project, exitCode: 0);

        $this->expectExceptionObject(ProjectRefused::checkoutNotFailed());

        $this->dispatch(new RestartProjectCheckoutCommand($project->id, $checkout->id));
    }

    /**
     * A project whose folder is ready.
     */
    private function projectOfActor(): Project
    {
        $this->actor();

        return $this->readyProject();
    }

    /**
     * The actor's checkout of the project folder, after Git ended with the exit code.
     */
    private function checkoutThatEndedWith(Project $project, int $exitCode): ProjectCheckout
    {
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = $project->getCheckout($created->id);

        $this->runWorkOf($project, $checkout, $exitCode);

        return $checkout->fresh();
    }

    /**
     * Runs the work that prepares the checkout, with Git ending with the exit code.
     */
    private function runWorkOf(Project $project, ProjectCheckout $checkout, int $exitCode): void
    {
        $this->agentsDocker()->exitCode = $exitCode;

        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $job->handle($this->app->make(CommandBus::class));
    }
}
