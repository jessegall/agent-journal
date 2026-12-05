<?php

declare(strict_types=1);

namespace Tests\Machinery\Access;

use App\Access\Models\User;
use App\Console\Commands\EnsureOwnerCommand;
use App\Inboxes\Models\Inbox;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The owner account named by the installation's settings exists with their password after every install,
 * so its login stays the same across resets; without both settings no account is made.
 */
#[TestsMachinery(EnsureOwnerCommand::class)]
final class EnsureOwnerCommandTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'inboxes', 'inbox_members',
        'assignments',
        'shell_receipts',
    ];

    public function test_it_makes_the_owner_with_its_inbox_once(): void
    {
        config([
            'journal.access.owner_email' => 'owner@journal.test',
            'journal.access.owner_password' => 'first-secret',
        ]);

        $this->artisan('access:owner-ensure')->assertSuccessful();
        $inboxes = Inbox::query()->withoutGlobalScopes()->count();
        $this->artisan('access:owner-ensure')->assertSuccessful();

        $owner = User::query()->where('email', 'owner@journal.test')->sole();
        $this->assertTrue(Hash::check('first-secret', $owner->password));
        $this->assertGreaterThan(0, $inboxes);
        $this->assertSame($inboxes, Inbox::query()->withoutGlobalScopes()->count());
    }

    public function test_a_changed_password_setting_resets_the_owner_password(): void
    {
        config([
            'journal.access.owner_email' => 'owner@journal.test',
            'journal.access.owner_password' => 'first-secret',
        ]);
        $this->artisan('access:owner-ensure')->assertSuccessful();

        config(['journal.access.owner_password' => 'second-secret']);
        $this->artisan('access:owner-ensure')->assertSuccessful();

        $owner = User::query()->where('email', 'owner@journal.test')->sole();
        $this->assertTrue(Hash::check('second-secret', $owner->password));
    }

    public function test_without_a_password_setting_no_account_is_made(): void
    {
        config([
            'journal.access.owner_email' => 'owner@journal.test',
            'journal.access.owner_password' => null,
        ]);

        $this->artisan('access:owner-ensure')->assertSuccessful();

        $this->assertSame(0, User::query()->count());
    }
}
