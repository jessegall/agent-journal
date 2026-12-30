<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Commands;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Delegation\Commands\DispatchFor\DispatchForCommand;
use Domain\Delegation\Contracts\DelegationApi;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\TestExtension\Jobs\DispatchWork;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchForCommand::class)]
final class DispatchForTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use SeedsProfiles;

    public function test_a_queued_dispatch_shares_the_resting_parents_copy_and_reuses_its_first_receipt(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$parent, $checkout] = $this->hostWithCopy($project, $docker, FolderMode::SeparateCopy);
        $runId = $this->mountedRunOf($parent, 'codex');
        $this->dispatch(new EndDriverRunCommand($runId));

        $profile = $this->readerProfile();
        $jobs = $this->app->make(Dispatcher::class);
        $job = new DispatchWork($parent->actorId, $profile->id, 'review-copy');
        Queue::fake([ReplyToMessage::class]);

        $this->current()->withoutActor(fn () => $jobs->dispatchSync($job));
        $first = $this->dispatchFor($parent, $profile, 'review-copy');
        $child = $this->newestChildIn('7');

        $newRunId = $this->scratchRunOf($parent);
        $this->dispatch(new EndDriverRunCommand($newRunId));
        $this->current()->withoutActor(fn () => $jobs->dispatchSync($job));
        $again = $this->dispatchFor($parent, $profile, 'review-copy');

        $this->assertSame([$first->agentId, $first->inboxId], [$again->agentId, $again->inboxId]);
        $this->assertSame([$child->id, $parent->id], [$first->agentId, $first->parentId]);
        $this->assertSame($parent->accountId, $child->accountId);
        $this->assertSame($checkout->branch->get(), $first->checkout->get()->branch->get());
        $this->assertTrue($first->isReadOnly);
        $this->assertDatabaseHas('project_checkouts', [
            'id' => $first->checkout->get()->id,
            'storage_id' => $checkout->storage_id,
            'shared_from_id' => $checkout->id,
        ]);
        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('messages', 1);

        $inboxes = $this->domain(InboxesApi::class);
        $filters = InboxFilters::all()->withMembers()->only($first->inboxId);
        $members = $inboxes->findMany($filters)->sole()->memberActorIds();

        $this->assertContains($parent->actorId, $members);
        $this->assertContains($child->actorId, $members);
        $this->assertThrows(
            fn () => $this->dispatchFor($parent, $profile, 'review-copy', 'Review something else.'),
            AgentRefused::class,
        );
    }

    public function test_a_writer_dispatches_from_the_commit_in_the_resting_parents_copy(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$parent, $checkout] = $this->hostWithCopy($project, $docker, FolderMode::SeparateCopy);
        $runId = $this->mountedRunOf($parent, 'codex');
        $this->dispatch(new EndDriverRunCommand($runId));

        $head = str_repeat('b', 40);
        $this->printCommit($docker, $head);
        Queue::fake([ReplyToMessage::class]);

        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'access' => ['tools' => ['write']],
        ]);

        $receipt = $this->dispatchFor($parent, $profile, 'write-copy');
        $copy = $project->getCheckout($receipt->checkout->get()->id);

        $this->assertSame(WorkspaceMode::Worktree, $receipt->workspaceMode);
        $this->assertSame($head, $copy->start_commit->get());
        $this->assertSame($checkout->storage_id, $copy->source_id);
        $this->assertNotSame($checkout->storage_id, $copy->storage_id);
    }

    #[WritesRecords('Simulates a concurrent dispatch committing its assignment after the second dispatch has read.')]
    public function test_a_racing_dispatch_cannot_commit_a_second_assignment(): void
    {
        $this->actor();

        $parent = $this->host();
        $runId = $this->scratchRunOf($parent);
        $this->dispatch(new EndDriverRunCommand($runId));
        Queue::fake([ReplyToMessage::class]);

        $profile = $this->readerProfile();
        $send = fn (): DispatchedAgentData => $this->dispatchFor($parent, $profile, 'same-work');
        $first = $send();
        $assignments = DB::table('agent_assignments');
        $digest = $assignments->value('request_digest');
        $assignments->update(['request_digest' => 'concurrent-dispatch']);

        DB::listen(static function (QueryExecuted $query) use ($digest): void {
            if (str_starts_with($query->sql, 'insert into "messages"')) {
                DB::table('agent_assignments')->update(['request_digest' => $digest]);
            }
        });

        $this->assertThrows($send, UniqueConstraintViolationException::class);
        $assignments->update(['request_digest' => $digest]);

        $this->assertSame($first->agentId, $send()->agentId);
        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_the_named_parents_profile_can_refuse_a_dispatch_without_a_run(): void
    {
        $this->actor();

        $parent = $this->host();
        $profile = $this->readerProfile();
        $this->dispatch(new AddProfileAgentCommand($profile->id, $parent->actorId));

        $jobs = $this->app->make(Dispatcher::class);
        $job = new DispatchWork($parent->actorId, $profile->id, 'refused');

        try {
            $this->current()->withoutActor(fn () => $jobs->dispatchSync($job));
            $this->fail('The named parent cannot dispatch work.');
        } catch (DelegationRefused $refused) {
            $this->assertSame('delegation.profile', $refused->refusal);
        }

        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_a_resting_parent_without_a_project_can_dispatch_work(): void
    {
        $this->actor();

        $parent = $this->host();
        $runId = $this->scratchRunOf($parent);
        $this->dispatch(new EndDriverRunCommand($runId));
        Queue::fake([ReplyToMessage::class]);

        $profile = $this->readerProfile();
        $receipt = $this->dispatchFor($parent, $profile, 'scratch');

        $this->assertSame($parent->id, $receipt->parentId);
        $this->assertTrue($receipt->checkout->isEmpty());
    }

    public function test_a_checkout_that_ended_cannot_be_shared_from_run_history(): void
    {
        [$parent, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($parent, 'codex');
        $this->dispatch(new EndDriverRunCommand($runId));
        $this->dispatch(new EndProjectCheckoutCommand($checkout->project_id, $checkout->id));
        $profile = $this->readerProfile();

        $this->assertThrows(fn () => $this->dispatchFor($parent, $profile, 'ended'), ProjectRefused::class);
        $this->assertDatabaseCount('agent_assignments', 0);
    }

    /**
     * The receipt of a review requested by the extension.
     */
    private function dispatchFor(
        AgentResource $parent,
        ProfileResource $profile,
        string $key,
        string $work = 'Review the latest changes.',
    ): DispatchedAgentData {
        $delegation = $this->domain(DelegationApi::class);

        return $delegation->dispatchFor($parent->actorId, $profile->id, 'Review changes', $work, $key);
    }

    /**
     * A profile for work that reads files.
     */
    private function readerProfile(): ProfileResource
    {
        return $this->profile(['driver' => 'codex', 'model' => 'gpt-6-luna', 'access' => ['tools' => ['read']]]);
    }

    /**
     * Records a run outside a project.
     */
    private function scratchRunOf(AgentResource $parent): string
    {
        $tokenHash = DriverRun::hashOf('scratch-run');
        $workingFolder = new Some(WorkingFolderReader::SCRATCH_FOLDER);
        $command = new CreateDriverRunCommand(
            $parent->actorId,
            '8',
            $tokenHash,
            AppServerDriver::class,
            DriverRunType::Turn,
            workingFolder: $workingFolder,
        );

        return $this->dispatch($command)->id;
    }
}
