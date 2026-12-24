<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberOpened;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OpenInboxCommand::class)]
final class OpenInboxTest extends EngineTestCase
{
    public function test_opening_an_inbox_reads_none_of_its_messages(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer, $reader]);

        $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'First'));
        $this->dispatch(new OpenInboxCommand($inbox->id));

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($reader);
        $this->assertCount(1, $inboxes->findMessages($filters, new MessageHeaders()));
    }

    public function test_a_hidden_inbox_is_shown_again(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$reader]);

        $inboxes->hide($inbox->id);

        $this->recordEvents();

        $this->dispatch(new OpenInboxCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $reader->actorId(),
            'is_hidden' => false,
        ]);

        $this->assertRaised(InboxMemberOpened::class);
    }

    public function test_the_inbox_opened_last_comes_before_the_inboxes_opened_before_it(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(label: 'First', members: [$reader]);

        $this->travel(1)->seconds();

        $second = $inboxes->create(label: 'Second', members: [$reader]);

        $this->travel(1)->seconds();

        $third = $inboxes->create(label: 'Third', members: [$reader]);

        $this->travel(1)->seconds();

        $this->dispatch(new OpenInboxCommand($first->id));

        $lastOpened = $inboxes->findMany(InboxFilters::shownTo($reader));

        $this->assertSame([$first->id, $third->id, $second->id], $lastOpened->pluck('id')->all());
    }

    public function test_an_inbox_the_actor_is_no_member_of_is_opened_without_a_tab(): void
    {
        $this->actor();

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: []);
        $stranger = $this->newActor();

        $this->asActor($stranger, fn () => $this->dispatch(new OpenInboxCommand($inbox->id)));

        $this->assertDatabaseCount('inbox_members', 0);
    }
}
