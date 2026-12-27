<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\RemoveFolderOfDeletedAccount;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveFolderOfDeletedAccount::class)]
final class RemoveFolderOfDeletedAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_folder_of_a_deleted_account_goes_once_no_agent_waits_for_another_account(): void
    {
        $this->actor();

        $accountId = $this->accountInNewFolder();
        $agent = $this->agentOn($accountId);
        $sessions = $this->app->make(LoginFileWriter::class)->sessionsPathOf($accountId);

        $this->dispatch(new DeleteAccountCommand($accountId));

        touch(dirname($sessions), now()->subDays(2)->getTimestamp());

        $this->app->call([new RemoveFolderOfDeletedAccount(), 'handle']);

        $this->assertDirectoryExists($sessions);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(true)));
        $this->app->call([new RemoveFolderOfDeletedAccount(), 'handle']);

        $this->assertDirectoryDoesNotExist(dirname($sessions));
    }

    public function test_the_folder_of_an_account_and_that_of_a_new_sign_in_stay(): void
    {
        $this->actor();

        $accountId = $this->accountInNewFolder();
        $signInId = '01JSGNNAAAAAAAAAAAAAAAAAAA';
        $logins = $this->app->make(LoginFileWriter::class);

        $logins->write($signInId, new CodexAccountProvider(), '{"token":"a-fake-login"}');

        touch(dirname($logins->sessionsPathOf($accountId)), now()->subDays(2)->getTimestamp());

        $this->app->call([new RemoveFolderOfDeletedAccount(), 'handle']);

        $this->assertTrue($logins->hasLogin($accountId, new CodexAccountProvider()));
        $this->assertTrue($logins->hasLogin($signInId, new CodexAccountProvider()));
    }

    /**
     * A Codex account whose login lies in a folder only this test uses, by its id.
     */
    private function accountInNewFolder(): string
    {
        $accountId = $this->codexAccount('Work');
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $this->app->make(LoginFileWriter::class)->write(
            $accountId,
            new CodexAccountProvider(),
            '{"token":"a-fake-login"}',
        );

        return $accountId;
    }
}
