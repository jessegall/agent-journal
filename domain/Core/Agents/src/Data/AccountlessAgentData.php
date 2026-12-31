<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\OtherDriverChoices;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * An agent whose account is gone, with a button for each other provider it can go on with.
 */
final class AccountlessAgentData extends JournalData
{
    /**
     * @param  list<PageActionData>  $actions  none while an account of its own provider takes it over
     */
    public function __construct(
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
    ) {}

    /**
     * The agent when it has no account; none while it has one, or for one its parent's driver runs.
     *
     * @param  string  $agentId
     * @return Option<self>
     */
    public static function of(string $agentId): Option
    {
        $agent = Agent::query()->findOrFail($agentId);

        if ($agent->isNative() || $agent->presentAccount()->isDefined()) {
            return new None();
        }

        $providerClass = $agent->driver::provider();

        return new Some(new self(self::actionsOf($agent, new $providerClass())));
    }

    /**
     * One button for each other provider with an account the agent may go on with.
     *
     * @param  Agent  $agent
     * @param  AccountProvider  $own
     * @return list<PageActionData>
     */
    private static function actionsOf(Agent $agent, AccountProvider $own): array
    {
        $container = Container::getInstance();
        $access = $container->make(AgentAccountAccess::class);

        if ($access->usableAccounts($agent->actor_id, $own)->exists()) {
            return [];
        }

        $actions = [];

        foreach ($container->make(AccountProviderRegistry::class)->all() as $provider) {
            if ($provider->equals($own)) {
                continue;
            }

            $account = $access->accountsFor($agent->actor_id, $provider)->first(
                static fn (Account $one): bool => $agent->driver::driverOn($one->asResource())->isDefined(),
            );

            if ($account !== null) {
                $label = __('agents.accountless.continue_on', ['provider' => $provider->label()]);

                $actions[] = PageActionData::ofCommand($label, SwitchAgentAccountCommand::class, $agent->id, [
                    'account' => $account->id,
                    ...self::choiceOn($agent, $own, $provider),
                ]);
            }
        }

        return $actions;
    }

    /**
     * The model and effort chosen for the agent on the provider, or else the provider's everyday ones.
     *
     * @param  Agent  $agent
     * @param  AccountProvider  $own
     * @param  AccountProvider  $provider
     * @return array{model: string, effort: string}
     */
    private static function choiceOn(Agent $agent, AccountProvider $own, AccountProvider $provider): array
    {
        $choices = Container::getInstance()->make(OtherDriverChoices::class)->besides($agent->actor_id, $own);

        foreach ($choices as $choice) {
            if ($choice->driver->equals($provider)) {
                return [
                    'model' => $choice->model,
                    'effort' => $choice->effort,
                ];
            }
        }

        $models = $provider->models();

        return [
            'model' => $models->everyday()->key(),
            'effort' => $models->defaultEffortKey(),
        ];
    }
}
