<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Inboxes\InboxesDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(InboxesIndexPage::class)]
final class InboxesIndexPageTest extends EngineTestCase
{
    public function test_the_actor_sees_the_inboxes_they_are_in(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesDomain::class);
        $mine = $inboxes->create($actor, new CreateInboxData('Mine'), [$actor]);
        $inboxes->create($actor, new CreateInboxData('Not mine'));

        $this->get('/inboxes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inboxes/Index')
            ->where('frame.title', 'Inboxes')
            ->has('results.items', 1)
            ->where('results.items.0.key', $mine->id)
            ->where('results.items.0.href', route('inboxes.show', $mine->id))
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
