<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Actors\Contracts\ActorNameReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SyncRemoteMembersCommand::class)]
final class SyncRemoteMembersTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_who_is_new_joins_who_left_goes_and_who_is_back_is_the_same_member(): void
    {
        $link = $this->hostLink($this->actor());

        $this->sync($link, self::member('a', 'Ada'), self::member('b', 'Bolt'));

        $ada = $this->memberOf($link, 'a');

        $this->assertCount(3, $this->idsIn($link));

        $this->sync($link, self::member('b', 'Bolt'));

        $this->assertNotContains($ada->actorId(), $this->idsIn($link));
        $this->assertFalse($this->memberOf($link, 'a')->isMember());

        $this->sync($link, self::member('a', 'Ada Lovelace'), self::member('b', 'Bolt'));

        $this->assertContains($ada->actorId(), $this->idsIn($link));
        $this->assertSame('Ada Lovelace', $this->app->make(ActorNameReader::class)->nameOf($ada->actorId()));
        $this->assertSame(2, $link->members()->count());
    }

    public function test_a_member_somebody_here_took_out_stays_out(): void
    {
        $link = $this->hostLink($this->actor());

        $this->sync($link, self::member('a', 'Ada'), self::member('b', 'Bolt'));

        $ada = $this->memberOf($link, 'a');

        $this->domain(InboxesApi::class)->removeMember($link->inbox_id->get(), $ada->actorId());

        $this->sync($link, self::member('a', 'Ada'), self::member('b', 'Bolt'));
        $this->assertNotContains($ada->actorId(), $this->idsIn($link));

        $this->sync($link, self::member('b', 'Bolt'));
        $this->assertNotContains($ada->actorId(), $this->idsIn($link));
    }

    /**
     * A person of the other journal.
     */
    private static function member(string $remoteId, string $name): NewRemoteMember
    {
        return new NewRemoteMember($remoteId, $name, RemoteMemberType::User);
    }

    /**
     * Sends who takes part there now.
     */
    private function sync(JournalLink $link, NewRemoteMember ...$members): void
    {
        $this->dispatch(new SyncRemoteMembersCommand($link->id, array_values($members)));
    }

    /**
     * The member as it is stored now.
     */
    private function memberOf(JournalLink $link, string $remoteId): RemoteMember
    {
        return $link->members()->where('remote_id', $remoteId)->sole();
    }

    /**
     * The actors in the chat.
     *
     * @param  JournalLink  $link
     * @return list<string>
     */
    private function idsIn(JournalLink $link): array
    {
        $filters = InboxFilters::all()->withMembers()->only($link->inbox_id->get());

        return $this->domain(InboxesApi::class)->findMany($filters)->sole()->memberActorIds();
    }
}
