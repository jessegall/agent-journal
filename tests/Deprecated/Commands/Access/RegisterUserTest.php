<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Access;

use App\Deprecated\Access\Commands\RegisterUser\RegisterUserCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Support\Facades\Hash;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * An administrator registers a user account from the command line, with its name, email, password and default inbox.
 */
#[TestsCommand(RegisterUserCommand::class)]
final class RegisterUserTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['users', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    private const string NAME = 'Grace Hopper';

    private const string EMAIL = 'grace@example.test';

    private const string PASSWORD = 'Compiler-Notes-1952';

    public function test_the_user_is_registered_with_its_inbox(): void
    {
        $command = new RegisterUserCommand(self::NAME, self::EMAIL, self::PASSWORD);
        $user = $this->app->make(JournalCommandDispatcher::class)->run(RegisterUserCommand::WORK, $command)->get();

        $registered = UserResolver::one($user->id)->resolve();
        $this->assertSame([self::NAME, self::EMAIL], [$registered->name, $registered->email]);
        $this->assertTrue(Hash::check(self::PASSWORD, $registered->password));
        $this->assertTrue(InboxResolver::one($registered->defaultInboxId())->resolve()->exists);
    }
}
