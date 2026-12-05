<?php

declare(strict_types=1);

namespace Tests\Machinery\Access;

use App\Access\Models\User;
use App\Console\Commands\ProvisionOwnerCommand;
use App\Inboxes\Models\Inbox;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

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

    private string $input;

    protected function setUp(): void
    {
        parent::setUp();

        $this->input = storage_path('framework/testing/owner-password-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists(dirname($this->input));
        config(['journal.access.owner_email' => self::EMAIL]);
    }

    protected function tearDown(): void
    {
        File::delete($this->input);

        parent::tearDown();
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

    public function test_without_a_password_no_account_is_made(): void
    {
        File::put($this->input, "\n");

        $this->artisan('access:owner-provision', ['--from' => $this->input])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_without_an_owner_email_no_account_is_made(): void
    {
        config(['journal.access.owner_email' => null]);
        File::put($this->input, 'first-secret');

        $this->artisan('access:owner-provision', ['--from' => $this->input])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    private function provision(string $password): void
    {
        File::put($this->input, $password);

        $this->artisan('access:owner-provision', ['--from' => $this->input])->assertSuccessful();
    }
}
