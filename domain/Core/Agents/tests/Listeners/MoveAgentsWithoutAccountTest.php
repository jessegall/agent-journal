<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;

#[ListenerTest(MoveAgentsWithoutAccount::class)]
final class MoveAgentsWithoutAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SESSION = 'a session';

    public function test_the_agents_of_a_removed_account_go_on_with_another_one_and_keep_their_sessions(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);
        $nextId = $this->codexAccount('Home');
        $logins = $this->app->make(LoginFileWriter::class);

        File::put($logins->sessionsPathOf($accountId).'/session.jsonl', self::SESSION);

        $this->dispatch(new DeleteAccountCommand($accountId));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $nextId,
        ]);

        $this->assertSame(self::SESSION, File::get($logins->sessionsPathOf($nextId).'/session.jsonl'));
        $this->assertFalse($logins->hasLogin($accountId, new CodexAccountProvider()));
    }

    public function test_agents_left_without_an_account_go_on_with_the_next_one_that_is_connected(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->dispatch(new DeleteAccountCommand($accountId));

        $nextId = $this->codexAccount('New login');

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $nextId,
        ]);
    }
}
