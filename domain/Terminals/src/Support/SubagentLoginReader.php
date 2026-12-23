<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\SubagentLoginData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Reads the login a subagent on the user's machine signs in with.
 */
final readonly class SubagentLoginReader
{
    public function __construct(private AgentsApi $agents, private LoginFileWriter $logins) {}

    /**
     * The login of the account the subagent of the run works on; none for one that works on the user's own login. An
     * account the owner of the chat may not use, or that has no token, gives only why.
     *
     * @param  string  $runId
     * @return Option<SubagentLoginData>
     */
    public function loginOf(string $runId): Option
    {
        $chat = TerminalChat::query()->forRun($runId)->firstOrFail();
        $agent = $this->agents->findMany(AgentFilters::forActors($chat->agent_actor_id))->sole();

        foreach (Account::findById($agent->accountId) as $account) {
            return Option::when(! $account->isLocal(), fn (): SubagentLoginData => $this->loginOn($account, $chat));
        }

        return new Some(self::refusalWith(__('terminals.subagent.account_gone')));
    }

    /**
     * The login of the account for the owner of the chat.
     */
    private function loginOn(Account $account, TerminalChat $chat): SubagentLoginData
    {
        $label = ['account' => $account->label];

        if (! $account->isAllowedFor($chat->owner_id)) {
            return self::refusalWith(__('terminals.subagent.account_not_allowed', $label));
        }

        return SubagentLoginData::from([
            'refusal' => __('terminals.subagent.signed_out', $label),
            'token' => $this->logins->setupTokenOf($account->id, $account->provider),
        ]);
    }

    /**
     * A login without a token, with why there is none.
     */
    private static function refusalWith(string $refusal): SubagentLoginData
    {
        return SubagentLoginData::from(['refusal' => $refusal]);
    }
}
