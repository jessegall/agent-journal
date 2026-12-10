<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Inboxes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * An inbox opens for exactly its members: one actor alone is a valid set, the order of the members never matters, and
 * a title only names a new inbox. An actor's own inbox may be opened by another actor, who stays out of it. An unknown
 * actor is refused.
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

    public function test_an_agent_opens_a_sole_members_inbox_without_joining_it(): void
    {
        $builder = $this->journal->actorCalled('Builder');

        $opened = $this->journal->runAs('Planner', new OpenInboxCommand([$builder], 'Builder'))->get();

        $inbox = InboxResolver::one($opened->id)->resolve();
        $this->assertTrue($inbox->hasActiveMember($builder));
        $this->assertFalse($inbox->hasActiveMember($this->journal->actorCalled('Planner')));
    }

    public function test_an_unknown_actor_is_refused(): void
    {
        $owner = $this->journal->actorCalled('Owner');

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
