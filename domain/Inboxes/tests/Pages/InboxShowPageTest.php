<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Http\Pages\InboxShowPage;
use Domain\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;

#[Tests(InboxShowPage::class)]
final class InboxShowPageTest extends EngineTestCase
{
    public function test_the_inbox_shows_beside_the_list_with_its_messages(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create($actor, new CreateInboxData('Team'), [$actor]);
        $inboxes->createMessage($actor, $inbox->id, new CreateMessageData('First'));
        $inboxes->createMessage($actor, $inbox->id, new CreateMessageData('Second'));

        $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inboxes/Index')
            ->where('selectedKey', $inbox->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.title', 'Team')
            ->has('reader.sections.0.lines', 2)
            ->where('reader.sections.0.lines.0.text', 'Second')
            ->has('reader.sections.1.lines', 1));
        $this->assertDatabaseCount('message_readers', 0);
    }

    public function test_an_unknown_inbox_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/inboxes/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}
