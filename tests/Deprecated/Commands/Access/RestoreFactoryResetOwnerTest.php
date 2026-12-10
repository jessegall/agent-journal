<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Access;

use App\Deprecated\Access\Commands\RestoreFactoryResetOwner\RestoreFactoryResetOwnerCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * After a factory reset the owner's kept account comes back under its own id and password, with its default inbox.
 */
#[TestsCommand(RestoreFactoryResetOwnerCommand::class)]
final class RestoreFactoryResetOwnerTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['users', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    private const string PASSWORD = 'Kept-Through-Reset-1';

    public function test_the_kept_account_comes_back_with_its_id_password_and_inbox(): void
    {
        $userId = Str::lower((string) Str::ulid());
        $hash = Hash::make(self::PASSWORD);
        $command = new RestoreFactoryResetOwnerCommand($userId, 'Ada Lovelace', 'ada@example.test', $hash);

        $this->app->make(JournalCommandDispatcher::class)->run(RestoreFactoryResetOwnerCommand::WORK, $command);

        $owner = UserResolver::one($userId)->resolve();
        $this->assertTrue(Hash::check(self::PASSWORD, $owner->password));
        $this->assertTrue(InboxResolver::one($owner->defaultInboxId())->resolve()->exists);
    }
}
