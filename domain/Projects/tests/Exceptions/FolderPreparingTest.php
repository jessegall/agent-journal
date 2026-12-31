<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Exceptions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\FolderPreparing;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderPreparing::class)]
final class FolderPreparingTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsInbox;
    use SeedsStorage;

    /**
     * The separate copy the agent asked for.
     */
    private string $checkoutId = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Starting an agent builds its image, whose files are otherwise downloaded.
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    public function test_an_agent_whose_folder_is_being_prepared_writes_nothing_in_the_chat_and_keeps_the_message_unread(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        foreach ([0, 39] as $attempt) {
            $this->app->call([
                new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, $attempt),
                'handle',
            ]);
        }

        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()));

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agentActor);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [$message->id],
            $actual,
        );

        $this->assertDatabaseMissing('agent_sessions', ['actor_id' => $agentActor->actorId()]);
    }

    public function test_a_reply_refused_while_the_folder_is_prepared_is_tried_again_without_a_line_in_the_chat(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, 1), 'handle']);

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt === 2);

        $this->assertCount(1, $this->messagesIn($inbox->id));

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agentActor);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [$message->id],
            $actual,
        );
    }

    public function test_a_reply_is_tried_once_more_and_then_only_when_the_wait_is_over(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $agentActor = $this->agentWithCopyOf($this->readyProject());
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        foreach ([0, 1, 2] as $attempt) {
            $this->app->call([
                new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, $attempt),
                'handle',
            ]);

            $this->travel(5 * (1 + $attempt))->minutes();
        }

        $tried = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt > 0);

        $this->assertSame([1, 2], $tried->pluck('attempt')->all());
    }

    public function test_the_chat_shows_the_start_before_a_worker_takes_the_copy_or_the_reply(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);

        $this->domain(InboxesApi::class)->send($inbox->id, 'Run the tests');

        $this->assertSame(ProjectCheckoutStatus::Preparing, $project->getCheckout($this->checkoutId)->status);

        $starts = $this->domain(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($inbox->id));

        $this->assertSame([AgentStartStatus::Running], $starts->pluck('status')->values()->all());
    }

    public function test_a_copy_and_an_image_are_made_side_by_side_and_the_reply_is_tried_once_the_copy_is_there(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id), 'handle']);

        $filters = AgentStartFilters::inInbox($inbox->id);
        $starts = $this->domain(AgentsApi::class)->findAgentStarts($filters)->values();
        $this->assertCount(1, $starts);
        $statuses = array_map(static fn (StartProgressData $step): StartStepStatus => $step->status, $starts[0]->steps);

        $this->assertSame(
            [StartStepStatus::Running, StartStepStatus::Running, ...array_fill(0, 3, StartStepStatus::Waiting)],
            $statuses,
        );

        $job = new PrepareProjectCheckout($project->id, $project->getCheckout($this->checkoutId)->operation_id);

        $this->app->call($job->handle(...));

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->isEarly);
    }

    public function test_a_message_to_an_agent_whose_copy_failed_waits_for_a_new_copy_and_says_why_that_one_failed(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);
        $checkout = $project->getCheckout($this->checkoutId);

        $this->agentsDocker()->exitCode = 4;
        $this->app->call(new PrepareProjectCheckout($project->id, $checkout->operation_id)->handle(...));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');
        $filters = AgentStartFilters::inInbox($inbox->id);

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id), 'handle']);

        $starts = $this->domain(AgentsApi::class)->findAgentStarts($filters);

        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->fresh()->status);
        $this->assertSame([AgentStartStatus::Running], $starts->pluck('status')->values()->all());

        $this->app->call(new PrepareProjectCheckout($project->id, $checkout->fresh()->operation_id)->handle(...));
        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, 1), 'handle']);

        $start = $this->domain(AgentsApi::class)->findAgentStarts($filters)->values()[0];

        $this->assertSame(ProjectRefused::emptyRepository()->getMessage(), $start->failure->get()->reason);
        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()));
    }

    /**
     * An agent that asked for a separate copy of the project, which is being prepared.
     */
    private function agentWithCopyOf(Project $project): Actor
    {
        $agentActor = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::SeparateCopy);

        $created = $this->asActor(
            $agentActor,
            fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)),
        );

        $this->checkoutId = $created->id;

        return $agentActor;
    }
}
