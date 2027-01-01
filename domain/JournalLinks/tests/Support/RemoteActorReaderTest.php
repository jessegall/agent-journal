<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Support\RemoteActorReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoteActorReader::class)]
final class RemoteActorReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsJournalLinks;

    public function test_a_member_of_another_journal_comes_from_there_and_nobody_else_does(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user);
        $person = $this->remoteMember($link);
        $agent = $this->remoteMember($link, 'Bolt', RemoteMemberType::Agent);

        $place = new Some(RecordReference::to(Inbox::class, $link->inbox_id->get()));

        $origins = $this->app->make(ActorOriginReader::class)
            ->originsOf([$user->actorId(), $person->actorId(), $agent->actorId()]);

        $this->assertEquals([
            $person->actorId() => new ActorOrigin('Journal of Ada', false, $place),
            $agent->actorId() => new ActorOrigin('Journal of Ada', true, $place),
        ], $origins);

        $this->assertEqualsCanonicalizing(
            [$person->actorId(), $agent->actorId()],
            $this->app->make(ActorOriginReader::class)->actorIdsFromElsewhere(),
        );
    }

    public function test_a_user_and_an_agent_of_this_journal_are_never_looked_up_among_the_outsiders(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $this->remoteMember($this->hostLink($user));
        $origins = $this->app->make(ActorOriginReader::class);

        $asked = static fn (): array => $origins->originsOf([$user->actorId(), $agent->actorId()]);

        $this->assertSame([], $this->queriesOn('journal_guests', $asked));
        $this->assertSame([], $this->queriesOn('remote_members', $asked));
    }

    public function test_while_nobody_joined_by_a_guest_link_guests_are_asked_once_and_then_not_at_all(): void
    {
        $member = $this->remoteMember($this->hostLink($this->actor()));
        $origins = $this->app->make(ActorOriginReader::class);
        $ask = static fn (): array => [
            $origins->isAnyFromElsewhere(),
            $origins->originsOf([$member->actorId()]),
            $origins->actorIdsFromElsewhere(),
        ];

        $ask();

        $this->assertSame([], $this->queriesOn('journal_guests', $ask));
        $this->assertSame([], $this->queriesOn('remote_members', fn () => $origins->isAnyFromElsewhere()));
    }

    public function test_a_member_who_joins_after_the_journal_answered_that_nobody_is_from_elsewhere_is_seen(): void
    {
        $link = $this->hostLink($this->actor());
        $origins = $this->app->make(ActorOriginReader::class);

        $this->assertFalse($origins->isAnyFromElsewhere());

        $this->remoteMember($link);

        $this->assertTrue($origins->isAnyFromElsewhere());
    }

    public function test_a_chat_with_a_member_of_another_journal_has_an_outsider(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user);
        $member = $this->remoteMember($link);
        $outsiders = $this->app->make(OutsiderReader::class);

        $this->assertFalse($outsiders->isIn($link->inbox_id->get()));

        $this->domain(InboxesApi::class)->addMember($link->inbox_id->get(), $member->actorId());

        $this->assertTrue($outsiders->isIn($link->inbox_id->get()));
    }
}
