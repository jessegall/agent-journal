<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A new actor gets an ordinary inbox of its own with itself as its member, bound to it by its personal name: opening
 * an inbox for the actor alone reaches it, and the name still finds it after its members change.
 */
#[TestsCommand(ProvisionActorInboxCommand::class)]
final class ProvisionActorInboxTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private const string TRUSTED_ENTRY = 'installation owner';

    public function test_the_actor_gets_its_personal_inbox_as_its_member(): void
    {
        $actor = $this->provision('Ada');

        $inbox = Inbox::findPersonalOf($actor);
        $this->assertTrue(InboxMember::isAttached($inbox->id, $actor));
        $this->assertSame('Ada', $inbox->label);
    }

    public function test_the_actor_alone_reaches_its_personal_inbox(): void
    {
        $actor = $this->provision('Ada');

        $opened = $this->journal->runAsJournal(
            CommandEntry::Application,
            self::TRUSTED_ENTRY,
            new OpenInboxCommand([$actor], 'Notes'),
        );

        $this->assertSame([Inbox::findPersonalOf($actor)->id, 'Ada'], [$opened, Inbox::findPersonalOf($actor)->label]);
    }

    public function test_the_personal_name_still_finds_the_inbox_after_a_member_joins(): void
    {
        $actor = $this->provision('Ada');
        $own = Inbox::findPersonalOf($actor)->id;
        $other = $this->provision('Bea');

        $this->journal->runAsJournal(CommandEntry::Application, self::TRUSTED_ENTRY, new JoinInboxCommand($own, $other));

        $this->assertSame($own, Inbox::findPersonalOf($actor)->id);
    }

    private function provision(string $name): ActorReference
    {
        $actor = ActorReference::of(User::factory()->create(['name' => $name]));

        $this->journal->runAsJournal(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new ProvisionActorInboxCommand($actor, $name),
        );

        return $actor;
    }
}
