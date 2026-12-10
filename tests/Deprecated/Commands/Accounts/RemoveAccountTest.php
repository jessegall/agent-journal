<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner removes an account: its row and its folder with the login go; an agent may not, and a missing account is
 * not found.
 */
#[TestsCommand(RemoveAccountCommand::class)]
final class RemoveAccountTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->account('Work')->signInAccount('Work');
    }

    public function test_the_account_and_its_login_folder_are_removed(): void
    {
        $work = $this->journal->accountCalled('Work');

        $this->journal->asOwner(new RemoveAccountCommand($work->id));

        $folder = FilePath::in(RootFolder::Accounts, $work->id);
        $this->assertNull(Account::query()->find($work->id));
        $this->assertFalse($this->app->make(FileService::class)->isFolder($folder));
    }

    public function test_a_missing_account_is_not_found(): void
    {
        $work = $this->journal->accountCalled('Work');
        $unknownId = Str::lower((string) Str::ulid());
        $ofUnknown = fn () => $this->journal->asOwner(new RemoveAccountCommand($unknownId));

        $this->assertThrows($ofUnknown, RecordUnavailable::class);
        $this->assertNotNull(Account::query()->find($work->id));
    }
}
