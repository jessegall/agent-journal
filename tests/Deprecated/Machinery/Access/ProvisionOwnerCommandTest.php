<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Access;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Console\Commands\ProvisionOwnerCommand;
use App\Inboxes\Models\Inbox;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The installer hands the owner's password to the app through the command's input: the owner is made once with its
 * inbox, a later password resets it, and no input or no email makes no account.
 */
#[TestsMachinery(ProvisionOwnerCommand::class)]
final class ProvisionOwnerCommandTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'inboxes', 'inbox_members',
        'assignments',
        'shell_receipts',
    ];

    private const string EMAIL = 'owner@journal.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.access.owner_email' => self::EMAIL]);
    }

    public function test_it_makes_the_owner_with_its_inbox_once(): void
    {
        $this->provision("first-secret\n");
        $inboxes = Inbox::query()->withoutGlobalScopes()->count();
        $this->provision("first-secret\n");

        $owner = User::query()->where('email', self::EMAIL)->sole();
        $this->assertTrue(Hash::check('first-secret', $owner->password));
        $this->assertGreaterThan(0, $inboxes);
        $this->assertSame($inboxes, Inbox::query()->withoutGlobalScopes()->count());
    }

    public function test_a_new_password_resets_the_owner_password(): void
    {
        $this->provision('first-secret');
        $this->provision('second-secret');

        $owner = User::query()->where('email', self::EMAIL)->sole();
        $this->assertTrue(Hash::check('second-secret', $owner->password));
    }

    public function test_the_owner_gets_the_name_the_installer_chose(): void
    {
        $this->assertSame(Command::SUCCESS, $this->runWithInput('first-secret', ['--name' => 'Ada']));

        $this->assertSame('Ada', User::query()->where('email', self::EMAIL)->sole()->name);
    }

    public function test_without_a_password_no_account_is_made(): void
    {
        $this->assertSame(Command::FAILURE, $this->runWithInput("\n"));

        $this->assertSame(0, User::query()->count());
    }

    public function test_without_an_owner_email_no_account_is_made(): void
    {
        config(['journal.access.owner_email' => null]);

        $this->assertSame(Command::FAILURE, $this->runWithInput('first-secret'));

        $this->assertSame(0, User::query()->count());
    }

    private function provision(string $password): void
    {
        $this->assertSame(Command::SUCCESS, $this->runWithInput($password));
    }

    /**
     * Runs the command with the text on its input stream, as the installer's pipe hands it the password.
     */
    /**
     * @param  array<string, string>  $options
     */
    private function runWithInput(string $text, array $options = []): int
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        $input = new ArrayInput(['command' => 'access:owner-provision', ...$options]);
        $input->setStream($stream);

        return $this->app->make(Kernel::class)->handle($input, new BufferedOutput());
    }
}
