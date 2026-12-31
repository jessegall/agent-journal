<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Contracts\AgentChoiceSource;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;

/**
 * Moves an agent whose account has no usage left before its next turn: to another account of the same driver, or else to
 * another driver of its choice.
 */
final readonly class UsedUpAccountSwitcher
{
    public function __construct(
        private AgentAccountAccess $access,
        private AccountChooser $chooser,
        private Journal $journal,
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Switches the agent when its account is used up and another has usage left; an agent whose account or model a user
     * picked by hand stays.
     *
     * @param  string  $agentId
     * @return void
     */
    public function switchWhenUsedUp(string $agentId): void
    {
        $agent = Agent::query()->findOrFail($agentId);
        $account = $agent->presentAccount()->getOrThrow(AccountRefused::deleted());

        if ($agent->is_choice_by_hand || $this->chooser->hasUsageLeft($account->asResource())) {
            return;
        }

        $own = new AgentChoice($account->provider, $agent->model->key(), $agent->effort->key());
        $choices = [$own, ...$this->otherChoicesOf($agent)];

        foreach ($choices as $choice) {
            foreach ($this->freeAccountOf($agent, $choice) as $free) {
                $data = SwitchAgentAccountData::new($choice->model, $choice->effort, isAutomatic: true);
                $switch = new SwitchAgentAccountCommand($agent->id, $free->id, $data);

                $this->current->actingAs($agent->actorId(), fn (): mixed => $this->commands->dispatch($switch));

                return;
            }
        }
    }

    /**
     * The choices for the other drivers that the agent may take.
     *
     * @param  Agent  $agent
     * @return list<AgentChoice>
     */
    private function otherChoicesOf(Agent $agent): array
    {
        foreach ($this->journal->extensions()->implementing(AgentChoiceSource::class)->make() as $source) {
            foreach ($source->choiceOf($agent->actorId()) as $choice) {
                $provider = $agent->account->provider;

                return $choice->besides($provider);
            }
        }

        return [];
    }

    /**
     * The newest account of the driver the agent may go on with that has usage left.
     *
     * @param  Agent  $agent
     * @param  AgentChoice  $choice
     * @return Option<Account>
     */
    private function freeAccountOf(Agent $agent, AgentChoice $choice): Option
    {
        $accounts = $this->access->accountsFor($agent->actorId(), $choice->driver);

        return Option::fromValue($accounts->first(
            fn (Account $account): bool => $account->id !== $agent->account_id
                && $this->chooser->hasUsageLeft($account->asResource()),
        ));
    }
}
