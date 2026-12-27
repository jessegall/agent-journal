<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Automation\Support\ChatPlaceAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(ChatPlaceAccess::class)]
#[TestSubject(ChatPlaceAccess::class)]
final class ChatPlaceAccessTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_writes_one_who_reads_along_reads_and_a_stranger_does_neither(): void
    {
        $this->newActor();

        $writer = $this->actor();
        $reader = $this->newActor();
        $stranger = $this->newActor();
        $chat = $this->inboxWith($writer, $reader);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $places = $this->app->make(PlaceAccessRegistry::class);
        $place = RecordReference::to(Inbox::class, $chat->id);

        $this->assertTrue($places->mayRead($writer, $place));
        $this->assertTrue($places->mayWrite($writer, $place));
        $this->assertTrue($places->mayRead($reader, $place));
        $this->assertFalse($places->mayWrite($reader, $place));
        $this->assertFalse($places->mayRead($stranger, $place));
        $this->assertFalse($places->mayWrite($stranger, $place));
    }
}
