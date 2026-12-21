<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\AddInboxFavorite\AddInboxFavoriteCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberFavoriteAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddInboxFavoriteCommand::class)]
final class AddInboxFavoriteTest extends EngineTestCase
{
    public function test_the_inbox_becomes_a_favorite_of_this_member_alone_and_once(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor, $this->newActor()]);

        $this->recordEvents();

        $this->dispatch(new AddInboxFavoriteCommand($inbox->id));
        $this->dispatch(new AddInboxFavoriteCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_favorite' => true,
        ]);

        $this->assertDatabaseCount('inbox_members', 2);
        $this->assertSame(1, $this->favoriteMemberCount());
        $this->assertRaised(InboxMemberFavoriteAdded::class);

        $this->assertTrue(
            $inboxes->findMany(InboxFilters::all()->withFavorite($actor)->only($inbox->id))->sole()->isFavorite(),
        );
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new AddInboxFavoriteCommand($inbox->id)));
    }

    /**
     * How many members made an inbox a favorite.
     */
    private function favoriteMemberCount(): int
    {
        return DB::table('inbox_members')->where('is_favorite', true)->count();
    }
}
