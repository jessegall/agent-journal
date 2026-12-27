<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Triggers;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Scripts\Triggers\MessageCreatedTrigger;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageCreatedTrigger::class)]
final class MessageCreatedTriggerTest extends EngineTestCase
{
    use SeedsOutsiders;

    public function test_a_script_hears_a_user_and_never_someone_of_another_journal(): void
    {
        $outsider = $this->outsider();
        $user = $this->actor();
        $inboxId = $this->sharedInbox($outsider, $user)->id;

        $this->assertTrue($this->hears($user, $this->writtenBy($user, $inboxId)));
        $this->assertFalse($this->hears($user, $this->writtenBy($outsider, $inboxId)));
    }

    /**
     * Whether a script of the actor gets the message.
     */
    private function hears(Actor $actor, MessageCreated $event): bool
    {
        return $this->app->make(MessageCreatedTrigger::class)->valuesFor($event, $actor)->isDefined();
    }

    /**
     * What is told of a new message of the writer.
     */
    private function writtenBy(Actor $writer, string $inboxId): MessageCreated
    {
        $inboxes = $this->domain(InboxesApi::class);
        $message = $this->asActor($writer, static fn () => $inboxes->send($inboxId, 'Hello.'));

        return new MessageCreated($inboxId, $message->id, $message->number, $writer->actorId(), [], 'Hello.');
    }
}
