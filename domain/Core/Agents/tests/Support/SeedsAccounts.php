<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Support\Str;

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
        config(['journal.accounts.root' => storage_path('framework/testing/accounts')]);

        $accountId = (string) Str::ulid();

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', $label);

        $this->dispatch(new CreateAccountCommand($accountId, $data));

        return $accountId;
    }

    /**
     * The actor of a new agent on a Codex account of its own.
     */
    protected function agentActor(): Actor
    {
        $agent = $this->agentOn($this->codexAccount('Agent'));

        return $this->domain(ActorsApi::class)->findOrFail($agent->actorId);
    }

    /**
     * A new Codex agent on the account.
     */
    private function agentOn(string $accountId): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $actor = $actors->findOrFail($actors->create()->id);

        return $this->dispatch(
            new CreateAgentCommand(
                $actor->actorId(),
                $accountId,
                CreateAgentData::new(driver: AppServerDriver::class, model: 'gpt-6-luna', effort: 'low'),
            ),
        );
    }
}
