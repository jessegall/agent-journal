<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Sessions\SessionSettings;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Contracts\AgentChoiceSource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\AgentAccountAccess;

/**
 * Gives what a turn may go on with when its provider does not answer, in the order it is tried: the other models of its
 * account, the other accounts of the provider, and then the other drivers its agent may take.
 */
final readonly class BusyTurnChoices
{
    public function __construct(
        private AgentAccountAccess $access,
        private AccountChooser $chooser,
        private Journal $journal,
        private Settings $settings,
    ) {}

    /**
     * The settings of the turn on each of them.
     *
     * @param  AgentResource  $agent
     * @param  SessionSettings  $own
     * @return list<SessionSettings>
     */
    public function of(AgentResource $agent, SessionSettings $own): array
    {
        $provider = new ($agent->driver::provider())();
        $models = $provider->models()->besides($own->model, $this->settings);

        $choices = array_map(
            $own->on($own->driver, $own->accountId, ?, $own->effort),
            $models,
        );

        foreach ($this->accountsOf($agent, $provider) as $account) {
            array_push($choices, ...$this->settingsOn($account, $agent, $own, $own->model->key(), $own->effort->key()));
        }

        foreach ($this->otherDriversOf($agent, $provider) as $choice) {
            foreach ($this->accountsOf($agent, $choice->driver) as $account) {
                array_push($choices, ...$this->settingsOn($account, $agent, $own, $choice->model, $choice->effort));
            }
        }

        return $choices;
    }

    /**
     * The settings on the account; nothing when the agent cannot work on it where it works now.
     *
     * @param  Account  $account
     * @param  AgentResource  $agent
     * @param  SessionSettings  $own
     * @param  string  $model
     * @param  string  $effort
     * @return list<SessionSettings>
     */
    private function settingsOn(
        Account $account,
        AgentResource $agent,
        SessionSettings $own,
        string $model,
        string $effort,
    ): array {
        $models = $account->provider->models();

        return $agent->driver::driverOn($account->asResource())
            ->map(static fn (string $driver): array => [
                $own->on($driver, $account->id, $models->modelOf($model), $models->effortOf($effort)),
            ])
            ->getOrElse([]);
    }

    /**
     * The accounts of the provider the agent may use and does not use now, with usage left.
     *
     * @param  AgentResource  $agent
     * @param  AccountProvider  $provider
     * @return list<Account>
     */
    private function accountsOf(AgentResource $agent, AccountProvider $provider): array
    {
        return $this->access->accountsFor($agent->actorId, $provider)
            ->filter(fn (Account $account): bool => $account->id !== $agent->accountId
                && $this->chooser->hasUsageLeft($account->asResource()))
            ->values()
            ->all();
    }

    /**
     * What the agent may take on the other drivers.
     *
     * @param  AgentResource  $agent
     * @param  AccountProvider  $provider
     * @return list<AgentChoice>
     */
    private function otherDriversOf(AgentResource $agent, AccountProvider $provider): array
    {
        foreach ($this->journal->extensions()->implementing(AgentChoiceSource::class)->make() as $source) {
            foreach ($source->choiceOf($agent->actorId) as $choice) {
                return $choice->besides($provider);
            }
        }

        return [];
    }
}
