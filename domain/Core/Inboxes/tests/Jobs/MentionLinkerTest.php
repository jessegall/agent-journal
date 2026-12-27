<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Jobs;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MentionLinker::class)]
final class MentionLinkerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_record_a_message_names_is_linked_to_the_message_and_to_its_inbox_once(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $actor = $this->actor();
        $named = $this->openInbox('Harbour planning', [$actor]);
        $inbox = $this->openInbox('Talk', [$actor]);

        $first = $inboxes->send($inbox->id, 'Look at the chat Harbour planning.');
        $second = $inboxes->send($inbox->id, 'The chat "harbor planning" again.');

        $links = $this->app->make(LinkReader::class);

        $this->assertSame([$first->id, $second->id], $links->idsLinkedTo(self::chat($named->id), Message::class));
        $this->assertSame([$inbox->id], $links->idsLinkedTo(self::chat($named->id), Inbox::class));
        $this->assertSame([], $links->subjectsOf(self::chat($inbox->id)));
    }

    public function test_an_inbox_that_names_itself_is_not_linked_to_itself(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Harbour planning', [$this->actor()]);

        $inboxes->send($inbox->id, 'This is the chat Harbour planning.');

        $this->assertSame([], $this->app->make(LinkReader::class)->idsLinkedTo(self::chat($inbox->id), Inbox::class));
    }

    private static function chat(string $id): RecordReference
    {
        return RecordReference::to(Inbox::class, $id);
    }
}
