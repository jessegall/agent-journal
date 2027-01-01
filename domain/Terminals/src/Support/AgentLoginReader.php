<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\AgentLoginData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Reads the login a child agent on the user's machine signs in with.
 */
final readonly class AgentLoginReader
{
    public function __construct(
        private AgentsApi $agents,
        private LoginFileWriter $logins,
        private AccountsApi $accounts,
        private AgentLoginKey $keys,
    ) {}

    /**
     * The key with which the terminal of the run gets the login of its account; none for one that works on the user's own
     * login.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function keyOf(string $runId): Option
    {
        $chat = TerminalChat::query()->forRun($runId)->firstOrFail();

        $isOwnLogin = $this->accountOf($chat)
            ->filter(static fn (AccountContract $account): bool => $account->isLocal)
            ->isDefined();

        return Option::when(! $isOwnLogin, fn (): string => $this->keys->of($runId));
    }

    /**
     * The login of the account the child agent of the run works on; none for one that works on the user's own login. An
     * account the owner of the chat may not use, or that has no token, gives only why.
     *
     * @param  string  $runId
     * @return Option<AgentLoginData>
     */
    public function loginOf(string $runId): Option
    {
        $chat = TerminalChat::query()->forRun($runId)->firstOrFail();

        foreach ($this->accountOf($chat) as $account) {
            return Option::when(! $account->isLocal, fn (): AgentLoginData => $this->loginOn($account, $chat));
        }

        return new Some(AgentLoginData::withoutToken(__('terminals.started_agent.account_gone')));
    }

    /**
     * The account the agent of the chat works on; none once it is deleted.
     *
     * @param  TerminalChat  $chat
     * @return Option<AccountContract>
     */
    private function accountOf(TerminalChat $chat): Option
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        return $this->accounts->findById($agent->accountId);
    }

    /**
     * The login of the account for the owner of the chat.
     */
    private function loginOn(AccountContract $account, TerminalChat $chat): AgentLoginData
    {
        $label = ['account' => $account->label];
        $isAllowed = $this->accounts->exists(AccountFilters::allowedFor($chat->owner_id)->only($account->id));

        if (! $isAllowed) {
            return AgentLoginData::withoutToken(__('terminals.started_agent.account_not_allowed', $label));
        }

        if ($account->signInRefusedAt->isDefined()) {
            $refusal = AccountRefused::signInRefused($account->provider->label(), $account->label);

            return AgentLoginData::withoutToken($refusal->getMessage());
        }

        return AgentLoginData::from([
            'refusal' => __('terminals.started_agent.signed_out', $label),
            'token' => $this->logins->setupTokenOf($account->id, $account->provider),
            'account' => $account->id,
        ]);
    }
}
