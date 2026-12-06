<?php

declare(strict_types=1);

namespace Tests\Commands\Access;

use App\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Access\Data\InstallationOwnerResult;
use App\Access\Models\User;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The installation ensures its owner: a new owner is made with its default inbox, an owner left without one by an
 * earlier failed run gets it, and a changed configured password is set on the same account.
 */
#[TestsCommand(EnsureInstallationOwnerCommand::class)]
final class EnsureInstallationOwnerTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['users', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    private const string EMAIL = 'owner@journal.test';

    public function test_a_new_owner_is_made_with_its_inbox(): void
    {
        $result = $this->ensure('first-secret');

        $owner = User::query()->findOrFail($result->userId);
        $this->assertTrue($result->wasCreated);
        $this->assertTrue(InboxResolver::oneById($owner->refresh()->defaultInboxId())->resolve()->exists);
    }

    public function test_an_owner_without_an_inbox_gets_one_and_a_changed_password_is_set(): void
    {
        $owner = User::createForInstallation('Owner', self::EMAIL, 'first-secret')->get();

        $result = $this->ensure('second-secret');

        $this->assertSame([$owner->id, false, true], [$result->userId, $result->wasCreated, $result->hasChangedPassword]);
        $this->assertTrue(Hash::check('second-secret', $owner->refresh()->password));
        $this->assertTrue(InboxResolver::oneById($owner->refresh()->defaultInboxId())->resolve()->exists);
    }

    private function ensure(string $password): InstallationOwnerResult
    {
        return $this->app->make(JournalCommandDispatcher::class)->runAsJournal(
            CommandEntry::HostControl,
            'installation owner',
            new EnsureInstallationOwnerCommand(self::EMAIL, $password, 'Owner'),
        )->get();
    }
}
