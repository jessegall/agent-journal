<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\PageLinkData;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Data\Builders\AccountCardDataBuilder;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account as its card shows it: its plan and limits, the agents on it, its models and the tokens of this week.
 */
#[Buildable]
#[TypeScript]
final class AccountCardData extends JournalData implements Contextual
{
    use AccountCardDataBuilder;

    /**
     * @param  string  $id
     * @param  string  $name
     * @param  DriverMarkData  $mark
     * @param  string  $line  the provider with the subscription, when it is known
     * @param  string  $state
     * @param  Option<AccountLimitsData>  $accountLimits  none while no limit was reported
     * @param  PageLinkData  $agents  how many agents are on the account and work now, linking to them
     * @param  list<PageLinkData>  $workingAgents
     * @param  string  $models
     * @param  string  $weeklyTokens
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $state,
        public readonly Option $accountLimits,
        public readonly PageLinkData $agents,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $workingAgents,
        public readonly string $models,
        public readonly string $weeklyTokens,
        public readonly Option $contextMenu,
    ) {}

    /**
     * The card of the account with the agents on it.
     *
     * @param  Account  $account
     * @param  DriverMarkData  $mark
     * @param  Collection<int, Agent>  $agents
     * @param  Collection<int, Agent>  $workingAgents
     * @return self
     */
    public static function ofAccount(
        Account $account,
        DriverMarkData $mark,
        Collection $agents,
        Collection $workingAgents,
    ): self {
        return self::builder()
            ->id($account->id)
            ->name($account->label)
            ->mark($mark)
            ->line(self::lineOf($account))
            ->state(self::stateOf($account))
            ->accountLimits(AccountLimitsData::ofAccount($account))
            ->agents(self::agentsLinkOf($account, $agents->count(), $workingAgents->count()))
            ->workingAgents($workingAgents->map(self::agentLinkOf(...))->values()->all())
            ->models(implode(', ', $account->provider->modelNames()))
            ->weeklyTokens(self::weeklyTokensOf($account))
            ->contextMenu(MenuReferenceData::to(AccountMenu::class, $account->id))
            ->build();
    }

    /**
     * The provider of the account, with its subscription when its program reported one.
     */
    private static function lineOf(Account $account): string
    {
        $label = $account->provider->label();

        return $account->subscription->map(self::subscriptionLine($label, ?))->getOrElse($label);
    }

    /**
     * The provider with the name of the subscription, such as Claude · Max plan.
     */
    private static function subscriptionLine(string $provider, string $subscription): string
    {
        return __('agents.account.subscription_line', [
            'provider' => $provider,
            'subscription' => Str::headline($subscription),
        ]);
    }

    /**
     * Where the login of the account is, in words.
     */
    private static function stateOf(Account $account): string
    {
        if ($account->isLocal()) {
            return __('agents.account.local');
        }

        return __('agents.account.signed_in');
    }

    /**
     * The tokens the account used this week in words, such as 4.1M tokens.
     */
    private static function weeklyTokensOf(Account $account): string
    {
        $tokens = $account->currentWeekTokens();
        $count = Number::abbreviate($tokens, maxPrecision: 1);

        return trans_choice('agents.account.used_tokens', $tokens, ['count' => $count]);
    }

    /**
     * The link to the agents on the account, saying how many there are and how many of them work now.
     */
    private static function agentsLinkOf(Account $account, int $count, int $workingCount): PageLinkData
    {
        $label = trans_choice('agents.account.agent_count', $count, ['working' => $workingCount]);

        return PageLinkData::of($label, route('agents.account', $account->id), false);
    }

    /**
     * The link to one agent, under its name.
     */
    private static function agentLinkOf(Agent $agent): PageLinkData
    {
        return PageLinkData::of($agent->name, route('agents.show', $agent->id), false);
    }
}
