<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Actors;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A new actor gets an ordinary inbox of its own with itself as its member, which the actor names as its default:
 * opening an inbox for the actor alone reaches it, the actor still names it after its members change, and provisioning
 * again keeps the one default.
 */
#[TestsCommand(ProvisionActorInboxCommand::class)]
final class ProvisionActorInboxTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private const string TRUSTED_ENTRY = 'provision actor inbox';

    public function test_the_actor_names_its_new_inbox_as_its_default_with_itself_as_its_member(): void
    {
        $actor = $this->provision('Ada');

        $inbox = InboxResolver::one($this->defaultInboxOf($actor))->resolve();
        $this->assertTrue(InboxResolver::one($inbox->id)->resolve()->hasActiveMember($actor));
        $this->assertSame('Ada', $inbox->label);
    }

    public function test_the_actor_alone_reaches_its_default_inbox(): void
    {
        $actor = $this->provision('Ada');

        $opened = $this->journal->asSystem(new OpenInboxCommand([$actor], 'Notes'),
            self::TRUSTED_ENTRY,
        )->get();

        $this->assertSame($this->defaultInboxOf($actor), $opened->id);
    }

    public function test_the_actor_still_names_its_inbox_after_a_member_joins_and_keeps_one_default(): void
    {
        $actor = $this->provision('Ada');
        $actorInbox = $this->defaultInboxOf($actor);
        $other = $this->provision('Bea');
        $this->journal->owner();

        $this->journal->asOwner(new JoinInboxCommand($actorInbox, $other));
        $this->journal->asSystem(new ProvisionActorInboxCommand($actor, 'Ada'), self::TRUSTED_ENTRY);

        $this->assertSame($actorInbox, $this->defaultInboxOf($actor));
    }

    private function provision(string $name): ActorReference
    {
        $actor = ActorReference::of(User::factory()->create(['name' => $name]));

        $this->journal->asSystem(new ProvisionActorInboxCommand($actor, $name), self::TRUSTED_ENTRY);

        return $actor;
    }

    private function defaultInboxOf(ActorReference $actor): string
    {
        return User::query()->findOrFail($actor->id)->defaultInboxId();
    }
}
