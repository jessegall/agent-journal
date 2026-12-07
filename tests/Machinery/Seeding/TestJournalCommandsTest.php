<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandBus;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Bus\RequestKey;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Inboxes\InboxResolver;
use App\Settings\Commands\SetSetting\SetSettingCommand;
use App\Settings\Dtos\SettingReference;
use App\Settings\Dtos\TextSettingValue;
use App\Settings\Setting\SettingRegistry;
use App\Support\CommandRegistry;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;
use Throwable;

/**
 * The journal sends a command as the actor in place, keyed or not, or as the journal through a trusted entry, and
 * asserts the result or refusal it gave.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalCommandsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_same_key_twice_gives_the_first_reply_and_one_change(): void
    {
        $this->journal->owner();
        $command = new SetSettingCommand(
            new SettingReference(SettingRegistry::CORE, 'display_name'),
            new TextSettingValue('Renamed'),
            0,
        );

        $first = $this->journal->run($command, 'key-1')->get();
        $again = $this->journal->run($command, 'key-1')->get();

        $this->journal->assertResult($first, $again);
        $this->assertSame(1, $this->journal->settingsRevision(SettingRegistry::CORE));
    }

    public function test_a_refused_command_and_an_unkeyed_one_leave_no_key_behind(): void
    {
        $this->journal->owner();

        $this->journal->assertRefused(
            CommandInputInvalid::class,
            fn () => $this->journal->run(new SendMessageCommand('inbox', '   ')),
        );
        $this->journal->runUnkeyed(
            new SetSettingCommand(
                new SettingReference(SettingRegistry::CORE, 'display_name'),
                new TextSettingValue('Renamed'),
                0,
            ),
        );

        $this->assertNull($this->app->make(RequestKey::class)->key());
    }

    public function test_keyed_work_runs_under_one_key_and_leaves_none_behind(): void
    {
        $this->journal->owner();
        $key = $this->app->make(RequestKey::class);

        $during = $this->journal->keyed(fn () => $key->key());

        $this->assertNotNull($during);
        $this->assertNull($key->key());
    }

    public function test_a_journal_command_runs_from_its_entry_and_the_owner_acts_again_after_it(): void
    {
        $this->journal->owner();

        $this->journal->runAtTrustedEntry(CommandEntry::HostControl, 'inbox install', new InstallInboxesCommand());

        $this->assertTrue(InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->exists);
        $this->assertSame($this->journal->ownerUser()->id, $this->app->make(CurrentActor::class)->actor()->id);
    }

    public function test_a_trusted_command_runs_through_its_entry_as_the_system(): void
    {
        $this->journal->owner();

        $this->journal->throughEntry(new InstallInboxesCommand());

        $this->assertTrue(InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->exists);
        $this->assertSame($this->journal->ownerUser()->id, $this->app->make(CurrentActor::class)->actor()->id);
    }

    public function test_a_command_run_as_the_system_runs_on_a_request_of_its_and_the_owner_acts_again_after_it(): void
    {
        $this->journal->owner();

        $this->journal->asSystem(new InstallInboxesCommand());

        $this->assertTrue(InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->exists);
        $this->assertSame($this->journal->ownerUser()->id, $this->app->make(CurrentActor::class)->actor()->id);
    }

    public function test_work_run_inside_an_entry_sends_that_entrys_commands(): void
    {
        $this->journal->owner();
        $install = new InstallInboxesCommand();
        $entry = $this->app->make(CommandRegistry::class)->entryOf($install::class);

        $this->journal->runInside($entry, fn () => $this->app->make(CommandBus::class)->run($install));

        $this->assertTrue(InboxResolver::named(Inbox::MAIN)->optional()->resolve()->get()->exists);
    }

    public function test_a_journal_command_from_the_wrong_entry_is_refused(): void
    {
        $this->journal->owner();

        $this->assertThrows(
            fn () => $this->journal->runAtTrustedEntry(
                CommandEntry::ShareGateway,
                'inbox install',
                new InstallInboxesCommand(),
            ),
        );
    }

    public function test_a_refusal_reaches_its_verifier_once_and_another_failure_passes_on(): void
    {
        $runs = 0;
        $seen = null;

        $this->journal->assertRefused(LogicException::class, function () use (&$runs): void {
            $runs++;

            throw new LogicException('refused');
        }, function (LogicException $refusal) use (&$seen): void {
            $seen = $refusal->getMessage();
        });

        $this->assertSame([1, 'refused'], [$runs, $seen]);
        $cause = new RuntimeException('cause');
        $this->assertThrows(
            fn () => $this->journal->assertRefused(LogicException::class, fn () => throw $cause),
            RuntimeException::class,
            'cause',
        );
    }

    public function test_an_act_that_is_not_refused_fails(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->journal->assertRefused(Throwable::class, fn () => null);
    }
}
