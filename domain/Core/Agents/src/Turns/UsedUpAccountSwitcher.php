<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AccountlessAgentMover;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\OtherDriverChoices;

/**
 * Moves an agent before its next turn: from a deleted account to another of its provider, and from a used up or
 * refused one to another account of the same driver, or else to another driver of its choice.
 */
final readonly class UsedUpAccountSwitcher
{
    public function __construct(
        private AgentAccountAccess $access,
        private AccountChooser $chooser,
        private OtherDriverChoices $choicesElsewhere,
        private AccountlessAgentMover $mover,
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Switches the agent when its account is gone, used up or refused and another can take it; an agent whose account
     * or model a user picked by hand stays on one that is used up or refused.
     *
     * @param  string  $agentId
     * @return void
     */
    public function switchWhenUsedUp(string $agentId): void
    {
        $agent = Agent::query()->findOrFail($agentId);
        $account = $agent->presentAccount()->getOrCall(fn (): Account => $this->accountAfterMove($agent));

        if ($agent->is_choice_by_hand || $this->chooser->canTakeTurn($account->asResource())) {
            return;
        }

        $own = new AgentChoice($account->provider, $agent->model->key(), $agent->effort->key());
        $choices = [$own, ...$this->choicesElsewhere->besides($agent->actorId(), $account->provider)];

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
     * The account the agent without one went to; refused while no account of its provider can take it.
     */
    private function accountAfterMove(Agent $agent): Account
    {
        $provider = $agent->driver::provider();

        $this->mover->moveTo(new $provider());

        $agent->refresh();

        return $agent->presentAccount()->getOrThrow(AccountRefused::deleted());
    }

    /**
     * The newest account of the driver the agent may go on with that can take a turn.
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
                && $this->chooser->canTakeTurn($account->asResource()),
        ));
    }
}
