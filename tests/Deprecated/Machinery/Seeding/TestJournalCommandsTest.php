<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\RequestKey;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Exceptions\InboxUnavailable;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Illuminate\Support\Str;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;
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
            InboxUnavailable::class,
            fn () => $this->journal->run(new SendMessageCommand((string) Str::ulid(), 'Nowhere.')),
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

    public function test_a_journal_command_runs_as_the_journal_and_the_owner_acts_again_after_it(): void
    {
        $this->journal->owner();

        $this->journal->asSystem(new InstallInboxesCommand(), 'inbox install');

        $this->assertTrue(Inbox::query()->withName(Inbox::MAIN)->firstOrFail()->exists);
        $this->assertSame($this->journal->ownerUser()->id, $this->app->make(CurrentActor::class)->actor()->id);
    }

    public function test_a_command_run_as_the_system_runs_on_a_request_of_its_and_the_owner_acts_again_after_it(): void
    {
        $this->journal->owner();

        $this->journal->asSystem(new InstallInboxesCommand());

        $this->assertTrue(Inbox::query()->withName(Inbox::MAIN)->firstOrFail()->exists);
        $this->assertSame($this->journal->ownerUser()->id, $this->app->make(CurrentActor::class)->actor()->id);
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
