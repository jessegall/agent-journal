<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\UsedChoiceData;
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
     * @param  Option<string>  $wait  what the agent waits for before it goes on with them
     */
    public function __construct(
        #[DataCollectionOf(AgentAccountChoiceData::class)]
        public readonly array $accounts,
        public readonly string $account,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $saveHref,
        public readonly Option $wait,
    ) {}

    /**
     * The choices of the chat's agent among the accounts, with what was chosen last as the chosen one.
     *
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @param  Collection<string, covariant AccountContract>  $accounts
     * @param  Option<string>  $wait
     * @param  list<class-string<Driver>>  $keptDrivers  the drivers the agent has a session on
     * @return self
     */
    public static function of(
        AgentContract $agent,
        string $inboxId,
        Collection $accounts,
        Option $wait,
        array $keptDrivers = [],
    ): self {
        $next = $agent->nextChoice;
        $account = $next->map(static fn (UsedChoiceData $choice): string => $choice->accountId);
        $model = $next->map(static fn (UsedChoiceData $choice): string => $choice->model);
        $effort = $next->map(static fn (UsedChoiceData $choice): string => $choice->effort);
        $choices = $accounts->map(AgentAccountChoiceData::forAgent($agent, ?, $keptDrivers));

        return self::from([
            'accounts' => $choices->values()->all(),
            'account' => $account->getOrElse($agent->accountId),
            'model' => $model->getOrElse($agent->model->key()),
            'effort' => $effort->getOrElse($agent->effort->key()),
            'saveHref' => route('chats.agent.update', $inboxId),
            'wait' => $wait,
        ]);
    }
}
