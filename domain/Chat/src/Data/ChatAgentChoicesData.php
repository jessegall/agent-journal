<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What the agent of an open chat runs on and what it can go on with, saved at once for its next turn.
 */
final class ChatAgentChoicesData extends JournalData
{
    /**
     * @param  list<AgentAccountChoiceData>  $accounts
     * @param  string  $account
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $saveHref
     */
    public function __construct(
        #[DataCollectionOf(AgentAccountChoiceData::class)]
        public readonly array $accounts,
        public readonly string $account,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $saveHref,
    ) {}

    /**
     * The choices of the chat's agent among the accounts.
     *
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @param  Collection<string, covariant AccountContract>  $accounts
     * @return self
     */
    public static function of(AgentContract $agent, string $inboxId, Collection $accounts): self
    {
        return self::from([
            'accounts' => $accounts->values()->all(),
            'account' => $agent->accountId,
            'model' => $agent->model->key(),
            'effort' => $agent->effort->key(),
            'saveHref' => route('chats.agent.update', $inboxId),
        ]);
    }
}
