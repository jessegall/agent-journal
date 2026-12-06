<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Accounts\Models\Account;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $this->journal->owner()->idleAgent('Reader')->startSession('Reader', 'Reader');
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

    public function test_an_agent_is_refused_and_a_missing_account_is_not_found(): void
    {
        $work = $this->journal->accountCalled('Work');
        $byAgent = fn () => $this->journal->runAs('Reader', new RemoveAccountCommand($work->id));
        $unknownId = Str::lower((string) Str::ulid());
        $ofUnknown = fn () => $this->journal->asOwner(new RemoveAccountCommand($unknownId));

        $this->assertThrows($byAgent, CommandAdmissionRefused::class);
        $this->assertThrows($ofUnknown, ModelNotFoundException::class);
        $this->assertNotNull(Account::query()->find($work->id));
    }
}
