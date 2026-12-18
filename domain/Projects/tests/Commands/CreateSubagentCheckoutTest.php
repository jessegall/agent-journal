<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Commands\CreateSubagentCheckout\CreateSubagentCheckoutCommand;
use Domain\Projects\Data\CreateSubagentCheckoutData;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(CreateSubagentCheckoutCommand::class)]
final class CreateSubagentCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([PrepareProjectCheckout::class]);
    }

    public function test_a_subagent_that_only_reads_shares_the_checkout_its_parent_s_run_mounted(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);
        $preparedBefore = Queue::pushed(PrepareProjectCheckout::class)->count();

        $this->createCheckout($runId, $child, $inboxId, DispatchMode::Direct);

        $this->assertDatabaseHas('project_checkouts', [
            'actor_id' => $child->getKey(),
            'role' => CheckoutRole::Reader->value,
            'shared_from_id' => $checkout->id,
            'storage_id' => $checkout->storage_id,
            'assignment_inbox_id' => $inboxId,
        ]);

        Queue::assertPushedTimes(PrepareProjectCheckout::class, $preparedBefore);
    }

    public function test_a_subagent_on_a_worktree_gets_its_own_copy_linked_to_its_assignment(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $this->createCheckout($runId, $child, $inboxId, DispatchMode::Worktree);

        $this->assertDatabaseHas('project_checkouts', [
            'actor_id' => $child->getKey(),
            'project_id' => $checkout->project_id,
            'mode' => FolderMode::Worktree->value,
            'role' => CheckoutRole::Ordinary->value,
            'status' => ProjectCheckoutStatus::Preparing->value,
            'assignment_inbox_id' => $inboxId,
        ]);

        $this->assertDatabaseMissing('project_checkouts', ['shared_from_id' => $checkout->id]);
        Queue::assertPushed(PrepareProjectCheckout::class);
    }

    public function test_a_parent_run_in_its_scratch_folder_is_refused(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->runOf($host->actorId, 'claude', None::create());
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $this->expectExceptionObject(ProjectRefused::dispatch('no_checkout'));

        $this->createCheckout($runId, $child, $inboxId, DispatchMode::Direct);
    }

    /**
     * A new actor for the subagent.
     */
    private function childActor(): Actor
    {
        $actors = $this->domain(ActorsApi::class);

        return $actors->findOrFail($actors->create()->id);
    }

    /**
     * The id of the inbox the subagent's assignment is given in.
     */
    private function assignmentInbox(Actor $child): string
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Ada']), [$child])->id;
    }

    /**
     * Gives the subagent its folder from the run, in the mode it works in.
     */
    private function createCheckout(string $runId, Actor $child, string $inboxId, DispatchMode $mode): void
    {
        $data = CreateSubagentCheckoutData::from(['mode' => $mode]);

        $this->dispatch(new CreateSubagentCheckoutCommand($runId, $child->getKey(), $inboxId, $data));
    }
}
