<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Access;

use App\Deprecated\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Deprecated\Access\Exceptions\FirstAccountRefused;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Hash;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * Setup makes the journal's first account with its name, email, password and default inbox, and refuses to make
 * another once any account exists.
 */
#[TestsCommand(CreateFirstAccountCommand::class)]
final class CreateFirstAccountTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['users', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    private const string NAME = 'Ada Lovelace';

    private const string EMAIL = 'ada@example.test';

    private const string PASSWORD = 'Engine-Notes-1843';

    public function test_the_first_account_is_made_with_its_inbox(): void
    {
        $accountId = $this->create(self::EMAIL);

        $account = UserResolver::one($accountId)->resolve();
        $this->assertSame([self::NAME, self::EMAIL], [$account->name, $account->email]);
        $this->assertTrue(Hash::check(self::PASSWORD, $account->password));
        $this->assertTrue($account->is_setup_owner);
        $this->assertTrue(InboxResolver::one($account->defaultInboxId())->resolve()->exists);
    }

    public function test_a_second_account_is_refused_once_one_exists(): void
    {
        User::create('Charles Babbage', 'charles@example.test', self::PASSWORD);

        $this->assertThrows(fn () => $this->create(self::EMAIL), FirstAccountRefused::class);

        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);
    }

    private function create(string $email): string
    {
        $command = new CreateFirstAccountCommand(self::NAME, $email, self::PASSWORD);
        $account = $this->app->make(JournalCommandDispatcher::class)->run(CreateFirstAccountCommand::WORK, $command)->get();

        return $account->id;
    }
}
