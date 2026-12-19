<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;

#[Tests(ReplyToMessage::class)]
final class ReplyToMessageTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsStorage;

    /**
     * The separate copy the agent asked for.
     */
    private string $checkoutId = '';

    public function test_an_agent_whose_folder_is_being_prepared_writes_nothing_in_the_chat_and_keeps_the_message_unread(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()));

        $this->assertSame(
            [$message->id],
            $inboxes->messageHeaders(MessageFilters::inInbox($inbox->id)->unreadBy($agentActor))->keys()->all(),
        );

        $this->assertDatabaseMissing('agent_sessions', ['actor_id' => $agentActor->actorId()]);
    }

    public function test_a_reply_refused_while_the_folder_is_prepared_is_tried_again_without_a_line_in_the_chat(): void
    {
        Queue::fake();

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, 1), 'handle']);

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt === 2);

        $this->assertCount(1, $this->messagesIn($inbox->id));

        $this->assertSame(
            [$message->id],
            $inboxes->messageHeaders(MessageFilters::inInbox($inbox->id)->unreadBy($agentActor))->keys()->all(),
        );
    }

    public function test_a_reply_is_tried_less_often_after_a_minute_and_no_more_once_the_wait_is_over(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agentActor = $this->agentWithCopyOf($this->readyProject());
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agentActor]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        foreach ([12, 39] as $attempt) {
            $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $message->id, $attempt), 'handle']);
        }

        $tried = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt > 0);

        $this->assertSame([13], $tried->pluck('attempt')->all());
    }

    public function test_an_agent_whose_copy_failed_replies_with_why_and_its_copy_is_prepared_again(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);
        $checkout = $project->getCheckout($this->checkoutId);

        $this->agentsDocker()->exitCode = 4;

        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $job->handle($this->app->make(CommandBus::class));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agentActor]);

        $inboxes->send($inbox->id, 'Run the tests');

        $this->assertSame(
            [ProjectRefused::emptyRepository()->getMessage()],
            $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()),
        );

        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->fresh()->status);
    }

    /**
     * An agent that asked for a separate copy of the project, which is being prepared.
     */
    private function agentWithCopyOf(Project $project): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agentActor->actorId(),
                $this->accountId(),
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
