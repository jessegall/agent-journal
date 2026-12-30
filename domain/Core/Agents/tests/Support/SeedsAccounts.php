<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Support\Facades\Queue;

/**
 * Seeds accounts whose logins lie under the test storage, and agents on them.
 */
trait SeedsAccounts
{
    /**
     * A Codex account with a login of its own, by its id.
     */
    private function codexAccount(string $label): string
    {
        return $this->heldAccount(new CodexAccountProvider(), $label);
    }

    /**
     * An account of the provider whose login the journal holds, by its id.
     */
    private function heldAccount(AccountProvider $provider, string $label): string
    {
        $accountId = $this->ownAccount($provider, $label);

        $this->dispatch(new ShareAccountCommand($accountId, isAllowed: true));

        return $accountId;
    }

    /**
     * An account of the provider that only the user who acts may use, by its id.
     */
    private function ownAccount(AccountProvider $provider, string $label): string
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts')]);

        $this->current()->acting()->getOrCall($this->actor(...));

        $start = new StartAccountLoginCommand(StartAccountLoginData::new($provider));
        $login = Queue::fakeFor(fn (): AccountLoginResource => $this->dispatch($start), [RunAccountLogin::class]);

        $this->app->make(LoginFileWriter::class)->write($login->id, $provider, '{"token":"a-fake-login"}');

        $this->dispatch(new FinishAccountLoginCommand($login->id, true));
        $this->dispatch(new UpdateAccountCommand($login->id, UpdateAccountData::new(label: $label)));

        return $login->id;
    }

    /**
     * The actor of a new agent on a Codex account of its own.
     */
    protected function agentActor(): Actor
    {
        return $this->agentOn($this->codexAccount('Agent'));
    }

    /**
     * An agent whose driver runs in a terminal on the user's machine.
     */
    private function terminalAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );
    }

    /**
     * A new Codex agent on the account.
     */
    private function agentOn(string $accountId): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $accountId,
                CreateAgentData::new(driver: AppServerDriver::class, model: 'gpt-6-luna', effort: 'low'),
            ),
        );
    }
}
