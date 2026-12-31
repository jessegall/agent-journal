<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Options\Some;
use Domain\Chat\Broadcasts\StartedAgentNarrationShown;
use Domain\Chat\Listeners\ShowStartedAgentNarration;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Events\MessageCreated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowStartedAgentNarration::class)]
final class ShowStartedAgentNarrationTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_line_of_narration_goes_to_the_user_whole_and_has_no_talk_read_again(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->actor();

        [, $child, $inboxId] = $this->assignedFamily();

        Event::fake([StartedAgentNarrationShown::class]);

        $created = [];

        Event::listen(MessageCreated::class, static function (MessageCreated $event) use (&$created): void {
            $created[] = $event;
        });

        $inboxes = $this->domain(InboxesApi::class);
        $copy = new Some(MessageCopy::narration());

        $this->asActor($child, static fn () => $inboxes->send($inboxId, 'I open the routes.', copy: $copy));
        $this->asActor($child, static fn () => $inboxes->send($inboxId, 'The routes are fine.'));

        Event::assertDispatchedTimes(StartedAgentNarrationShown::class, 1);
        Event::assertDispatched(
            StartedAgentNarrationShown::class,
            static fn (StartedAgentNarrationShown $shown): bool => $shown->agentId === $child->id
                && $shown->message->isNarration,
        );

        $isReadAgain = array_map(
            static fn (MessageCreated $event): bool => $event->isInGroup(AddressedLineEvent::class),
            $created,
        );

        $this->assertSame([false, true], $isReadAgain);
    }
}
