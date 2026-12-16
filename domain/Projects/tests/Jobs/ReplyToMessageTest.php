<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Exceptions\FolderPreparing;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;

#[Tests(ReplyToMessage::class)]
final class ReplyToMessageTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * The separate copy the agent asked for.
     */
    private string $checkoutId = '';

    public function test_an_agent_whose_folder_is_being_prepared_replies_with_the_refusal_and_keeps_the_message_unread(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => FolderPreparing::refusal()->getMessage(),
        ]);

        $this->assertSame([$message->id], $inboxes->unreadMessageIdsOf($inbox->id, $agentActor));
        $this->assertDatabaseMissing('agent_sessions', ['actor_id' => $agentActor->getKey()]);
    }

    public function test_a_reply_refused_while_the_folder_is_prepared_is_tried_again_and_says_so_once(): void
    {
        Queue::fake();

        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        $this->app->call([new ReplyToMessage($agentActor->getKey(), $inbox->id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($agentActor->getKey(), $inbox->id, $message->id, 1), 'handle']);

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt === 2);

        $this->assertDatabaseCount('messages', 2);
        $this->assertSame([$message->id], $inboxes->unreadMessageIdsOf($inbox->id, $agentActor));
    }

    public function test_a_reply_is_tried_less_often_after_a_minute_and_no_more_once_the_wait_is_over(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agentActor = $this->agentWithCopyOf($this->readyProject());
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        foreach ([12, 39] as $attempt) {
            $this->app->call([
                new ReplyToMessage($agentActor->getKey(), $inbox->id, $message->id, $attempt),
                'handle',
            ]);
        }

        $tried = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->attempt > 0);

        $this->assertSame([13], $tried->pluck('attempt')->all());
    }

    public function test_an_agent_whose_copy_failed_replies_with_why_it_failed(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agentActor = $this->agentWithCopyOf($project);
        $checkout = $project->getCheckout($this->checkoutId);

        $this->agentsDocker()->exitCode = 4;

        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $job->handle($this->app->make(CommandBus::class));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);

        $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => ProjectRefused::emptyRepository()->getMessage(),
        ]);
    }

    /**
     * An agent that asked for a separate copy of the project, which is being prepared.
     */
    private function agentWithCopyOf(Project $project): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::SeparateCopy]);

        $created = $this->asActor($agentActor, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data, None::create())));

        $this->checkoutId = $created->id;

        return $agentActor;
    }
}
