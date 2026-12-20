<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Pages;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(InboxesIndexPage::class)]
final class InboxesIndexPageTest extends EngineTestCase
{
    public function test_the_actor_sees_the_inboxes_they_are_in(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $viewers = $inboxes->create(label: 'Mine', members: [$actor]);

        $inboxes->create(label: 'Not mine');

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
