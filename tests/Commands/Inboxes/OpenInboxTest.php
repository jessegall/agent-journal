<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Access\Commands\DisableUser\DisableUserCommand;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Event;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An inbox opens for exactly its members: one actor alone is a valid set, the order of the members never matters, and
 * a title only names a new inbox. An actor's own inbox may be opened by another actor, who stays out of it. An opener
 * outside a larger set, a member named twice and an unknown actor are refused.
 */
#[TestsCommand(OpenInboxCommand::class)]
final class OpenInboxTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    private const string UNKNOWN_AGENT = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Builder');
    }

    public function test_one_actor_opens_an_inbox_alone(): void
    {
        $inboxId = $this->open(['Owner'], 'Notes');

        $expected = [$this->journal->actorCalled('Owner')->text()];
        $actual = array_map(fn (ActorReference $member) => $member->text(), InboxResolver::one($inboxId)->resolve()->activeActors());
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_members_in_any_order_reach_one_inbox(): void
    {
        $first = $this->open(['Owner', 'Planner', 'Builder'], 'Team');

        $this->assertSame($first, $this->open(['Builder', 'Owner', 'Planner'], 'Team'));
    }

    public function test_another_title_reaches_the_same_inbox_without_renaming_it(): void
    {
        $first = $this->open(['Owner', 'Planner'], 'Build');
        Event::fake([InboxOpened::class]);

        $again = $this->open(['Owner', 'Planner'], 'Release');

        $this->assertSame([$first, 'Build'], [$again, Inbox::query()->findOrFail($first)->label]);
        Event::assertNotDispatched(InboxOpened::class);
    }

    public function test_an_agent_outside_the_members_is_refused(): void
    {
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];

        $this->assertThrows(
            fn () => $this->journal->runAs('Planner', new OpenInboxCommand($members, 'Theirs')),
            ActorNotAllowed::class,
        );
    }

    public function test_an_agent_opens_a_sole_members_inbox_without_joining_it(): void
    {
        $builder = $this->journal->actorCalled('Builder');

        $opened = $this->journal->runAs('Planner', new OpenInboxCommand([$builder], 'Builder'))->get();

        $inbox = InboxResolver::one($opened->id)->resolve();
        $this->assertTrue($inbox->hasActiveMember($builder));
        $this->assertFalse($inbox->hasActiveMember($this->journal->actorCalled('Planner')));
    }

    public function test_an_agent_never_opens_an_inbox_the_journal_is_in(): void
    {
        $members = [$this->journal->actorCalled('Planner'), ActorReference::system()];

        $this->assertThrows(
            fn () => $this->journal->runAs('Planner', new OpenInboxCommand($members, 'Journal')),
            ActorNotAllowed::class,
        );
    }

    public function test_a_disabled_user_among_the_members_is_refused(): void
    {
        $this->journal->user('Guest');
        $guest = $this->journal->actorCalled('Guest');
        $this->journal->asOwner(new DisableUserCommand($this->journal->userCalled('Guest')->email));
        $members = [$this->journal->actorCalled('Planner'), $guest];

        $this->assertThrows(
            fn () => $this->journal->runAs('Planner', new OpenInboxCommand($members, 'Guest')),
            ActorNotAllowed::class,
        );
    }

    public function test_a_member_named_twice_or_an_unknown_actor_is_refused(): void
    {
        $owner = $this->journal->actorCalled('Owner');

        $this->assertThrows(
            fn () => $this->journal->run(new OpenInboxCommand([$owner, $owner])),
            CommandInputInvalid::class,
        );
        $this->assertThrows(
            fn () => $this->journal->run(new OpenInboxCommand([$owner, ActorReference::forAgent(self::UNKNOWN_AGENT)])),
            InvalidInboxMemberGroup::class,
        );
    }

    /**
     * @param  list<string>  $names
     */
    private function open(array $names, string $title): string
    {
        return $this->journal->run(new OpenInboxCommand(array_map($this->journal->actorCalled(...), $names), $title))->get()->id;
    }
}
