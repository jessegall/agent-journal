<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Http\InboxFormFactory;
use Domain\Core\Inboxes\Http\Pages\InboxShowPage;
use Domain\Core\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;

#[Tests(InboxShowPage::class)]
final class InboxShowPageTest extends EngineTestCase
{
    public function test_the_inbox_shows_beside_the_list_with_its_messages(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'First']));
        $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'Second']));

        $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inboxes/Index')
            ->where('selectedKey', $inbox->id)
            ->where('frame.slotComponent.owner', 'Core/Inboxes')
            ->where('frame.slotComponent.path', 'components/reader/InboxReader')
            ->where('reader.title', 'Team')
            ->where('reader.primaryActions.0.label', InboxFormFactory::WRITE)
            ->has('reader.secondaryActions', 3)
            ->has('reader.sections', 0)
            ->where('members.title', 'Members')
            ->has('members.lines', 1)
            ->has('messages.items', 2)
            ->where('messages.items.0.text', 'Second')
            ->where('messages.items.0.note', fn (string $note) => str_starts_with($note, 'Tester')));

        $this->assertDatabaseCount('message_readers', 0);
    }

    public function test_scrolling_down_reads_the_next_page_of_older_messages(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);

        foreach (range(1, 51) as $number) {
            $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => "Message text {$number}"]));
        }

        $firstPage = $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('messages.items', 50)
            ->where('messages.items.0.text', 'Message text 51'));

        $nextPage = $this->get("/inboxes/{$inbox->id}?messages_page=2")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('messages.items', 1)
            ->where('messages.items.0.text', 'Message text 1'));

        $this->assertSame(2, $firstPage->viewData('page')['scrollProps']['messages']['nextPage']);
        $this->assertSame(1, $nextPage->viewData('page')['scrollProps']['messages']['previousPage']);
        $this->assertNull($nextPage->viewData('page')['scrollProps']['messages']['nextPage']);
        $this->assertContains('messages.items', $nextPage->viewData('page')['mergeProps']);
    }

    public function test_an_unknown_inbox_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/inboxes/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}
