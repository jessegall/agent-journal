<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutConfirmed;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(ConfirmProjectCheckoutCommand::class)]
final class ConfirmProjectCheckoutTest extends EngineTestCase
{
    use SeedsStorage;

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    public function test_confirming_twice_gives_one_ready_checkout_and_one_event(): void
    {
        $checkout = $this->preparingCheckout();

        $this->recordEvents();

        $this->confirm($checkout, $checkout->generation);
        $this->confirm($checkout, $checkout->generation);

        $ready = $checkout->fresh();

        $this->assertSame(ProjectCheckoutStatus::Ready, $ready->status);
        $this->assertSame(self::COMMIT, $ready->start_commit);
        $this->assertSame('main', $ready->branch);
        $this->assertDatabaseCount('project_checkouts', 1);
        $this->assertRaised(ProjectCheckoutConfirmed::class, static fn (ProjectCheckoutConfirmed $event): bool => $event->checkoutId === $checkout->id);
    }

    public function test_a_result_of_an_older_generation_is_refused(): void
    {
        $checkout = $this->preparingCheckout();

        $this->expectExceptionObject(ProjectRefused::olderCheckoutResult());

        $this->confirm($checkout, '01jz0000000000000000000000');
    }

    /**
     * A checkout of the project folder that waits for its result.
     */
    private function preparingCheckout(): ProjectCheckout
    {
        $this->actor();

        $project = $this->readyProject();

        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);

        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return $project->getCheckout($created->id);
    }

    /**
     * Sends the result of the checkout's operation about that generation.
     */
    private function confirm(ProjectCheckout $checkout, string $generationId): void
    {
        $data = ConfirmProjectCheckoutData::from(['commit' => self::COMMIT, 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($checkout->project_id, $checkout->id, $checkout->operation_id, $generationId, $data));
    }
}
