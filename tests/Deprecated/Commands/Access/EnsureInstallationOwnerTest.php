<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Access;

use App\Deprecated\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Deprecated\Access\Data\InstallationOwnerResult;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Hash;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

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

        $owner = UserResolver::one($result->userId)->resolve();
        $this->assertTrue($result->wasCreated);
        $this->assertTrue(InboxResolver::one($owner->refresh()->defaultInboxId())->resolve()->exists);
    }

    public function test_an_owner_without_an_inbox_gets_one_and_a_changed_password_is_set(): void
    {
        $owner = User::createForInstallation('Owner', self::EMAIL, 'first-secret');

        $result = $this->ensure('second-secret');

        $this->assertSame([$owner->id, false, true], [$result->userId, $result->wasCreated, $result->hasChangedPassword]);
        $this->assertTrue(Hash::check('second-secret', $owner->refresh()->password));
        $this->assertTrue(InboxResolver::one($owner->refresh()->defaultInboxId())->resolve()->exists);
    }

    private function ensure(string $password): InstallationOwnerResult
    {
        $command = new EnsureInstallationOwnerCommand(self::EMAIL, $password, 'Owner');

        return $this->app->make(JournalCommandDispatcher::class)->run('installation owner', $command)->get();
    }
}
