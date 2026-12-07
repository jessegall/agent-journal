<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Bus\Enums\CommandEntry;
use App\Inboxes\BuiltInInboxCatalogue;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The journal installs its named inboxes, the main inbox among them, as ordinary inboxes bound to their names;
 * installing again adds none, and the main name still finds its inbox after its members change.
 */
#[TestsCommand(InstallInboxesCommand::class)]
final class InstallInboxesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'inbox install';

    public function test_the_named_inboxes_are_installed_once(): void
    {
        $this->install();
        $installed = $this->namedInboxIds();
        $this->install();

        $this->assertTrue(InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->forwards_members);
        $this->assertSame($installed, $this->namedInboxIds());
    }

    public function test_the_main_name_still_finds_its_inbox_after_a_member_joins(): void
    {
        $this->install();
        $main = InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->id;
        $this->journal->owner()->agent('Planner');

        $this->journal->runAtTrustedEntry(
            CommandEntry::Application,
            'inbox membership',
            new JoinInboxCommand($main, $this->journal->actorCalled('Planner')),
        );

        $this->assertSame($main, InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->id);
    }

    private function install(): void
    {
        $this->journal->runAtTrustedEntry(CommandEntry::HostControl, self::TRUSTED_ENTRY, new InstallInboxesCommand());
    }

    /**
     * @return list<string>
     */
    private function namedInboxIds(): array
    {
        $names = [Inbox::MAIN, ...array_keys(BuiltInInboxCatalogue::SOURCES)];

        return array_map(static fn (string $name): string => InboxResolver::named($name)->optional()->resolve()->get()->id, $names);
    }
}
