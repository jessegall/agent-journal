<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Core\Inboxes\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[PageTest(InboxesIndexPage::class)]
final class InboxesIndexPageTest extends EngineTestCase
{
    public function test_the_actor_sees_the_inboxes_they_are_in(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $viewers = $inboxes->create(CreateInboxData::from(['label' => 'Mine']), [$actor]);

        $inboxes->create(CreateInboxData::from(['label' => 'Not mine']));

        $this->get('/inboxes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Inboxes')
            ->has('results.items', 1)
            ->where('results.items.0.key', $viewers->id)
            ->where('results.items.0.href', route('inboxes.show', $viewers->id))
            ->where('selectedKey', null));
    }

    public function test_an_actor_in_no_inbox_sees_the_empty_list(): void
    {
        $this->actor();

        $this->get('/inboxes')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->has('frame.empty.title'));
    }
}
