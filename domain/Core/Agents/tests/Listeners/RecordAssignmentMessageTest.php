<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\RecordAssignmentMessage;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\WorkMessageContents;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Events\MessageCreated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordAssignmentMessage::class)]
final class RecordAssignmentMessageTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);
    }

    public function test_what_the_child_writes_while_it_works_is_a_message_and_after_it_a_report(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Only the web ones.'));
        $this->asActor($child, fn (): string => $this->write($inboxId, 'There are ten.'));

        $types = WorkMessage::query()->oldest('id')->get()->pluck('type')->all();

        $this->assertSame(
            [WorkMessageType::Job, WorkMessageType::Message, WorkMessageType::Report],
            $types,
        );
    }

    public function test_a_message_that_is_announced_again_is_kept_once(): void
    {
        [$parent, , $inboxId] = $this->assignedFamily();
        $announced = [];
        Event::listen(MessageCreated::class, static function (MessageCreated $created) use (&$announced): void {
            $announced[] = $created;
        });

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Only the web ones.'));

        $this->app->make(RecordAssignmentMessage::class)->handle(array_last($announced));

        $this->assertSame(2, WorkMessage::query()->count());
    }

    public function test_a_deleted_message_is_left_out(): void
    {
        [$parent, , $inboxId] = $this->assignedFamily();

        $messageId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Never mind.'));
        $kept = WorkMessage::query()->latest('id')->firstOrFail();

        $this->asActor($parent, fn () => $this->dispatch(new DeleteMessageCommand($inboxId, $messageId)));

        $contents = $this->app->make(WorkMessageContents::class);
        $filters = WorkMessageFilters::all()->only([$kept->id]);

        $this->assertEmpty($this->domain(AgentsApi::class)->findWorkMessages($filters, $contents));
    }
}
