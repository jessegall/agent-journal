<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\RemoveInboxFavorite\RemoveInboxFavoriteCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberFavoriteRemoved;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveInboxFavoriteCommand::class)]
final class RemoveInboxFavoriteTest extends EngineTestCase
{
    public function test_the_member_takes_the_inbox_off_its_favorites_once(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor]);

        $inboxes->addFavorite($inbox->id);

        $this->recordEvents();

        $this->dispatch(new RemoveInboxFavoriteCommand($inbox->id));
        $this->dispatch(new RemoveInboxFavoriteCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_favorite' => false,
        ]);

        $this->assertRaised(InboxMemberFavoriteRemoved::class);

        $this->assertFalse(
            $inboxes->findMany(InboxFilters::all()->withFavorite($actor)->only($inbox->id))->sole()->isFavorite(),
        );
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new RemoveInboxFavoriteCommand($inbox->id)));
    }
}
